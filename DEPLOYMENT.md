# Deployment

**Production:** https://geogallery.blazingsun.space · Hostinger shared hosting (same account as talkila) · PHP 8.5 ·
MariaDB 12.3 · deployed by GitHub Actions over SSH.

```bash
ssh -p 65002 -i ~/.ssh/talkila_deploy u383076216@46.202.158.29
cd domains/blazingsun.space/public_html/geogallery      # the project folder on the server
```

## 1. How a release works

```
Your machine                     GitHub                                   Hostinger
npm version patch
git push && git push --tags ──▶  checks ─▶ release check ─▶ bundle ─▶ deploy ──SSH──▶ public_html/geogallery/
```

| Job | Runs on | What it does |
|---|---|---|
| 🔍 Lint (report-only) | everything | ESLint (`resources/js`), Stylelint (`resources/scss`), release-rule tests. Never fails the build |
| 🐳 Docker image | everything | Builds the PHP 8.6 + Node image once, cached by Dockerfile/composer hash |
| 🧪 PHPUnit — API / 🌐 Web | everything | Docker stack (nginx, Laravel, MariaDB 12.3), migrated + seeded, `--testsuite Api` / `Web` |
| 🎭 E2E | everything | Same stack, Chromium desktop + mobile, `tests/e2e` |
| 🏷️ Release check | tags | Tag `vX.Y.Z` = root `package.json` version, higher than every earlier release, commit on master |
| 📦 Bundle | tags | `scripts/build-release.sh`: git-tracked `geogalleries.backend`, `composer --no-dev`, Vite build, root `.htaccess` |
| 🚀 Deploy | tags | `scripts/deploy.sh`: maintenance on → rsync changed files → migrate + caches → maintenance off → smoke test |

Release: `npm version patch` (bumps `package.json`, commits, tags) on master, then `git push && git push --tags`.
`[deploy-only]` in the release commit message (or the "Deploy only" box of a manual run on a tag) skips the tests.
A failed deploy leaves the site in maintenance mode: fix, then redeploy or run `php artisan up` on the server.

Test groups (`tests/groups.json`): a push or PR picks its groups with a flag: `[test: store]` or `[test: store,auth]` in
the head commit message (push) or the PR title (PR); `[test: all]` or no flag runs all, and an unknown name fails the
run with the list of valid names. Release tags always run all groups. A manual run (Actions → Run workflow) takes
**Test groups** instead. The 🧭 Test groups job (`scripts/ci/pick-groups.mjs`) decides and shows the groups and why in
the run summary.

The deploy never uploads or deletes `.env`, `storage/` or `public/storage`.

## 2. Server layout

`public_html/geogallery/` is the Laravel project root and the subdomain's document root. Its `.htaccess`
(`deploy/root.htaccess`) rewrites every request into `public/`, so `.env`, `vendor/`, `storage/` are never reachable;
the smoke test checks that after every deploy.

## 3. One-time setup

### 3.1 Subdomain and database

1. hPanel → Domains → Subdomains: create `geogallery.blazingsun.space` with document root `public_html/geogallery`, and
   enable SSL for it.
2. hPanel → Databases: `u383076216_geogalleries` (user `u383076216_geogalleries`).
3. hPanel → Advanced → PHP configuration for the subdomain: PHP 8.5 (GD with WebP and EXIF are enabled on this
   account; `max_file_uploads` is 20, which the place form enforces).

### 3.2 GitHub repository settings

The talkila deploy key already has SSH access to this account, so it is reused. Repository → Settings → Secrets and
variables → Actions (or the `gh` commands below):

| Name | Kind | Value |
|---|---|---|
| `SSH_PRIVATE_KEY` | secret | whole `~/.ssh/talkila_deploy` file |
| `SSH_HOST` | variable | `46.202.158.29` |
| `SSH_PORT` | variable | `65002` |
| `SSH_USER` | variable | `u383076216` |
| `DEPLOY_PATH` | variable | `domains/blazingsun.space/public_html/geogallery` |

```bash
gh secret set SSH_PRIVATE_KEY -R donmilorad87/geogalleries < ~/.ssh/talkila_deploy
gh variable set SSH_HOST -R donmilorad87/geogalleries -b 46.202.158.29
gh variable set SSH_PORT -R donmilorad87/geogalleries -b 65002
gh variable set SSH_USER -R donmilorad87/geogalleries -b u383076216
gh variable set DEPLOY_PATH -R donmilorad87/geogalleries -b domains/blazingsun.space/public_html/geogallery
```

Also create an environment named `production` (Settings → Environments); add required reviewers there if releases
should wait for approval. Server host keys are pinned in `deploy/known_hosts`.

### 3.3 Production `.env`

Template: `deploy/production.env.example`. Your filled copy is `~/geogalleries-production.env` (APP_KEY generated,
database password and the shared `blazingsun@` mail password already set) — never commit it. Upload it:

```bash
ssh -p 65002 -i ~/.ssh/talkila_deploy u383076216@46.202.158.29 'mkdir -p domains/blazingsun.space/public_html/geogallery'
scp -P 65002 -i ~/.ssh/talkila_deploy ~/geogalleries-production.env \
    u383076216@46.202.158.29:domains/blazingsun.space/public_html/geogallery/.env
ssh -p 65002 -i ~/.ssh/talkila_deploy u383076216@46.202.158.29 \
    'chmod 600 domains/blazingsun.space/public_html/geogallery/.env'
```

After changing `.env` on a running site: `php artisan config:cache` in the project folder.

### 3.4 External services

| Service | Setting |
|---|---|
| Mail | Shared hPanel mailbox `blazingsun@blazingsun.space` (same as medical) → `MAIL_USERNAME` / `MAIL_PASSWORD` |
| Map tiles | OpenStreetMap's public tile server, no key. Its usage policy forbids heavy use: switch `TILE_URL` in `resources/js/components/MapView.js` to a paid/self-hosted provider if traffic grows |

The first deploy runs `php artisan storage:link` (uploaded photos live in `storage/app/public`, never touched by
deploys). 

### 3.4b The site's galleries

The 132 galleries of `database/seeders/data/galleries.json` (+ photos, which ship in every release bundle) are imported
by `GalleriesSeeder`, owned by the "Geo Galleries" site account, without demo accounts. It skips every gallery whose
title already exists, so after adding galleries to the manifest (and releasing), run it again to add only the new ones:

```bash
ssh -p 65002 -i ~/.ssh/talkila_deploy u383076216@46.202.158.29 'cd domains/blazingsun.space/public_html/geogallery &&
  php -d memory_limit=1024M artisan db:seed --class=GalleriesSeeder --force'
```

It is deliberately not part of the deploy: a site gallery an admin deleted on production would come back. First import:
2026-12-18 (132 galleries, 268 places, 703 photos, ~2 minutes).

### 3.5 Admin account

Created by the first deploy from `vars.ADMIN_USERNAME` / `vars.ADMIN_EMAIL` / `secrets.ADMIN_PASSWORD` (only while no
admin exists). More admins: `/adminportal/admins`.

## 4. Rules for migrations

Production runs MariaDB 12.3 (same as CI): schema builder only, no engine-specific SQL. Deploys run `migrate --force`
while the site is in maintenance mode, so a migration only needs to be compatible with the code it ships with.


## 5. GDPR package and scheduler

- **Package source.** `blazingsun/laravel-gdpr` comes from its public GitHub repository
  (https://github.com/donmilorad87/laravel-gdpr, Composer `vcs` repository, tagged releases `vX.Y.Z`). To ship a
  package change: commit + tag it there, then `composer update blazingsun/laravel-gdpr` here.
- **Daily retention task.** Hostinger has no crontab over SSH, so `.github/workflows/maintenance.yml` runs
  `php artisan gdpr:retention` over SSH every day at 03:17 UTC (and on demand: Actions → Daily maintenance).
- **Every deploy** (scripts/deploy.sh) also runs `LegalSeeder` + `FaqSeeder` (they only add what is missing) and,
  while no admin exists, creates the first admin portal account from `vars.ADMIN_USERNAME`, `vars.ADMIN_EMAIL` and
  `secrets.ADMIN_PASSWORD`. Still by hand, once: the GDPR contacts (controller, DPO, supervisory authority) at
  `/adminportal/gdpr`, and the controller's name/address in the privacy policy (publish a new version there).
