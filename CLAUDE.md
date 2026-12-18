# CLAUDE.md

**Geo Galleries**: photo galleries of places, each place pinned on a map. A gallery (e.g. a mountain or a river)
has one or more places; every place has a location, optional altitude, author-defined facts ("Water depth: ~2.3 m")
and its own photos. Same repo layout and CI/CD as `~/Desktop/medical`.

| Directory | Purpose |
|-----------|---------|
| `geogalleries.backend/` | Laravel 13 app (Blade + vanilla JS ES6 classes bundled by Vite, SCSS, Leaflet) |
| `Docker/` | nginx (self-signed TLS), Laravel (PHP 8.6-FPM + GD/EXIF + Node 26), MariaDB init |
| `scripts/`, `deploy/`, `.github/` | CI/CD: release bundle, SSH deploy, workflow (see `DEPLOYMENT.md`) |
| `tests/e2e/`, `tests/ci/` | Playwright E2E, release-rule tests (root `package.json`) |

## Local development

```bash
docker compose up -d --build --wait
docker compose exec -u www-data laravel php artisan migrate --seed  # site users demo, voter + admin portal account admin (/adminportal/login) — all Password1!; 132 real galleries
cd geogalleries.backend && npm install && npm run build             # or npm run dev (npm on the host, not root in the container)

# https://local.geogalleries.com via ~/Desktop/reverse-proxy (stack binds 127.0.0.28). Hosts: "192.168.0.109 local.geogalleries.com"
# phpMyAdmin: https://local.geogalleries.com/phpmyadmin/

# Artisan ALWAYS as www-data: root-created logs/views break php-fpm
docker compose exec -u www-data laravel vendor/bin/phpunit           # Api + Web suites, database geogalleries_test
npx playwright test --workers=4                                      # E2E against the running stack (needs the seed)
npm run test:unit                                                    # node --test (tests/unit, e.g. the JS pager rule)
npm run lint                                                         # ESLint + Stylelint (BEM class names) + Pint
npm run test:groups -- store,auth                                    # only some test groups (tests/groups.json; --list, --check, all)
```

`public/storage` is a relative symlink (`ln -sfn ../storage/app/public public/storage`); `.env` is host-owned, so
`php artisan key:generate` inside the container cannot write it. Local mail goes to the Mailtrap sandbox.
The Docker network has a fixed subnet (10.168.28.0/24): this machine's default address pools are used up.

## Architecture

- **Gallery status**: `draft` → owner submits (needs ≥ 1 place, every place ≥ 1 photo) → `pending` → admin
  publishes/rejects. Any owner edit of a published/rejected gallery or its places sends it back to `pending`
  (`GeoGallery::markChangedBy`). Non-public galleries answer **404** to others (`GeoGalleryPolicy::view`).
- **Photos** (`App\Services\ImageStore`, GD): EXIF rotation applied, longest side 1920 px + 480 px thumb, both WebP;
  re-encoding strips EXIF/GPS. Max 20 files per request (production `max_file_uploads`), 20 MB, 50 MP. Stored on the
  `public` disk under `galleries/{id}/`; model `deleted` events remove the files.
- **Facts**: `places.facts` JSON `[{label, value}]`, blank form rows dropped.
- **Viewer** (`resources/js/components/GeoViewer.js`), laid out like the reference template
  (toni.timeflyfishing.com geogals): title → story carousel (one big photo per gallery) → gallery description →
  place strip (full-width landscape per gallery scene: `resources/images/scenes/{river,mountain,steppe,forest,beach,
  lake,canyon}.svg`; the place's round photo travels along it; info card with coordinates/altitude/facts pinned bottom) → photo carousel → Leaflet map. Data: `GET /api/galleries/{slug}`
  (`GeoGallery::toViewerArray`) or inline JSON on the gallery page.
- **OwlCarousel.js**: Owl-style, transform stage, mouse/touch drag (`lib/drag.js`) with rubber-band edges and flick,
  snapping, nav, dots, responsive `items`. **Fancybox.js**: fancyBox-3-style viewer on a native `<dialog>` — toolbar
  (← counter →, slideshow, fullscreen, zoom, thumbnails, download, share, close), keys (arrows/PageUp/PageDown,
  Home/End, Esc/Backspace, P/Space, F, G, Z), wheel paging, swipe to page, swipe up/down to close, click to zoom
  (`ImageZoom.js`, drag pans), loop, idle-hide UI, photo credit in the caption.
- **Maps** (`MapView.js`): Leaflet + Leaflet.markercluster (UMD: `window.L` is set before importing it), divIcon dots,
  OpenStreetMap tiles, lazy-loaded. Map text is always DOM nodes, never HTML strings.
- **Theme**: after toni.timeflyfishing.com — photo background on `html` (+ `body::before` for overlay-scrollbar
  devices; `resources/images/background.jpg`), header/main/footer joined as one translucent panel, no blur, dark title
  bars, Varela Round (@fontsource). **Dark/light**: one SCSS map per theme in `base/_theme.scss` → CSS custom
  properties on `<html data-theme>`; components use only the `$color-*` vars (`abstracts/_variables.scss`). An inline
  head script sets the theme before paint (localStorage, else OS); `ThemeToggle.js` switches it. Scrollbar green,
  `scrollbar-gutter: stable` (no layout shift). One visually hidden `<h1 class="hero__title">` per page (layout).
- **Seed data**: `database/seeders/data/galleries.json` (132 real galleries with written descriptions and a scene,
  places with real or approximate coordinates) + `data/photos/*.jpg` — Wikimedia Commons photos, CC BY-SA, credited
  per photo in `place_images.credit` (shown in the Fancybox caption). `SeedManifestTest` guards the manifest.
  `DemoStoreSeeder` (local only) puts 6 single photos + 4 bundles in the store; imported photos keep the
  photographer + licence as `author_name` (Commons licences require the credit).
- **Pagination**: 12 per page (`GeoGallery::STORY_PER_PAGE`, order `storyOrder`: newest first, id breaks ties).
  Numbered pager `partials/pager.blade.php` (first 2 · current ±1 · last 2, "…", Previous/Next, Go to page) with the
  rule in `App\Support\PageLinks` (home page, competitions). The gallery page's
  story carousel holds only the page containing the gallery and has only previous/next arrows naming the neighbouring
  gallery (`StoryNav.js`, `prev`/`next` in the viewer JSON); past the page edge it loads `GET /api/galleries?page=`.
- **Competitions**: admin creates (dates in UTC). Owners enter published galleries until it closes. Logged-in,
  verified users vote once per competition (unique `votes(competition_id, user_id)`), never for their own gallery.
  Counts and ranking are public only after `ends_at`; admins always see them.
- **i18n**: EN (default), SR Latin, FR, ES as lang files (`lang/{sr,fr,es}.json`, keys = English text, + group files
  status/competition/scene/auth/passwords/validation). Languages live in the `languages` table (`Language::active()`,
  cached); admins add languages and translate every term at `/adminportal/languages` — `translations` rows override
  the files via `App\Services\DatabaseTranslationLoader`; `TranslationCatalog` lists the terms (`lang/sr.json` is the
  master list; `TranslationTest` fails when a `__()` string is missing, or FR/ES lack a term). Header language
  dropdown with flags (`public/images/flags/*.webp`, Wikimedia, public domain). JS strings: layout `#i18n` JSON.
  Site name `__('Geo Galleries')` (SR "Geo Galerije").
- **Localized addresses**: every public page has one address per language — words in `lang/{locale}/routes.php`
  (`/geo-galleries|geo-galerije|geo-galeries|geo-galerias`, `/map|karta|carte|mapa`, competitions, faq), unique
  across languages. `App\Support\LocalizedRoutes`: each word is a route parameter `p_*` limited to all spellings, so
  route names are unchanged; `SetLocale` takes the language from the address (remembered in the session), fills the
  words via `URL::defaults()` and strips them before the controller. Layout `partials/alternate-links`: canonical +
  hreflang + x-default. The language switch reopens the same page in the new language. A language without a
  routes.php (admin-added) uses the English words. Old `/galleries/{slug}` → 301. Auth/owner/admin URLs stay English.
- **Admin**: separate accounts — `admins` table, guard `admin` (`App\Models\Admin`), own login `/adminportal/login`
  (`Admin\AdminLoginController`; guests on `/adminportal*` are sent there; first admin: `php artisan
  geogalleries:admin {username} {email}`, more at `/adminportal/admins`, never removing yourself). An admin is never a
  site user: site login refuses admins and the site account. The site's own content belongs to the **site account**
  (`users.is_site`, `User::siteAccount()`, nobody signs in to it): on the owner pages (dashboard, gallery/place/venue
  forms — route middleware `site.actor`, `ActAsSiteAccount`, prioritised before `auth`) a signed-in admin works as it
  for that request only, so those galleries publish without review and read "by Geo Galleries" (no terms checkbox /
  acceptance for it). Gate `admin` = Admin or the site account (so GDPR retention/deletion never erases it).
  `/adminportal` (`admin/nav.blade.php`): review queue, all galleries (filter/search; edit/delete any), users (search,
  block → can't log in + galleries hidden via `scopePublished`/`isPublic`, delete = GDPR erase; never the site
  account), admins, competitions, FAQ (`faqs` per language, EN fallback), languages + translations, store, venues,
  GDPR (`/adminportal/gdpr`, package admin routes on `auth:admin`). Logins are limited to 10/min per account + IP.
  Tests: `actingAs($user)` means guard `web` (`Tests\TestCase::be`); admin requests use `actingAs($admin, 'admin')`.
- **Terms**: Terms/Privacy/Cookie policy are versioned GDPR policies (v1 from `LegalSeeder`, safe in production:
  `php artisan db:seed --class=LegalSeeder --force`; `FaqSeeder` likewise). Creating a gallery requires ticking the
  terms (recorded with `Gdpr::recordAcceptance`). Seeded galleries belong to the seeded site account `geogalleries`.
- **Competition galleries**: `/competitions/{id}/geo-galleries/{slug}` (`competitions.galleries.show`) — the viewer holds
  only that competition's published entries; the arrows take names from the loaded list.
- **GDPR**: package `blazingsun/laravel-gdpr` (source `~/Desktop/gdpr` = github.com/donmilorad87/laravel-gdpr, spec
  `SPEC.md`), installed from that GitHub repo (Composer `vcs`, `^1.0`). Package change: commit + tag `vX.Y.Z` +
  push there, then `composer update blazingsun/laravel-gdpr` here **on the host** (`--ignore-platform-req=php`).
  Layout: `<x-gdpr::consent-mode />` + `<x-gdpr::banner />`; registration: `Gdpr::registrationRules()` +
  `Gdpr::recordRegistration()`; this app's personal data = `DataSource` classes in `app/Gdpr/` (export +
  erase each), listed in `config/gdpr.php` `sources` (only the bridge keys; the rest merges from the package). Erasure
  keeps the account row anonymised (`App\Gdpr\AccountAnonymiser` = `gdpr.account_deleter`): orders and author earnings
  stay linked to it by law (author still owed), galleries/venues/votes are deleted, the real identity + replaced store
  credits are kept encrypted (`users.anonymised_identity`); admins see it on the user page and can restore the account
  (`POST /adminportal/users/{id}/restore`; the user then resets the password). The Stripe customer is kept on purpose. User zone `/privacy`,
  guest requests `/privacy-request`, policies `/legal/{privacy|terms|cookies}`, admin `/adminportal/gdpr`.
  Daily `gdpr:retention`: locally the scheduler; in production `.github/workflows/maintenance.yml` (no crontab on Hostinger).
  E2E: `tests/e2e/global-setup.js` accepts the banner once and shares only the consent cookie.
- **Photo licence & originals**: `ImageStore` also keeps a full-size JPEG (EXIF/GPS stripped) on the private `local`
  disk (`place_images.original_path`); the site shows only ≤ 1920 px WebP. Entering a competition requires ticking the
  photo licence (`competitions/license.blade.php`, `CompetitionEntry::LICENSE_VERSION`, `license_accepted_at`):
  shared ownership, Geo Galleries may sell the photos, the author gets a share.
- **Store** (`/store|prodavnica|boutique|tienda`): admin takes licensed photos (licensed competition entries or admin
  galleries, with an original) into the store (`StorePhotoImporter` copies them to `store/`, so gallery/account deletion
  never breaks sales), sells products = 1 photo or a bundle. Buyers log in, pay, download originals at `/purchases`.
  `Checkout::markPaid` is idempotent (row lock) and records `author_earnings` (`AuthorShares`: price × share %, split per
  photo, site photos keep theirs); admin marks payouts paid. Orders snapshot title/price/currency.
  **Cart**: product ids in the session (`App\Services\Cart`, `/cart`, no login until checkout); one order holds
  several `order_items` (each with its own price, author share and photo ids, earnings summed per author). "Buy now"
  on a product page is the same checkout with one item. **Refunds** (`/adminportal/orders`): Stripe/PayPal through
  their APIs (`Gateway::refund`), NestPay is refunded in the bank's portal and only marked here; refunded orders stop
  downloads and drop author shares not yet paid out.
- **Payments** (`app/Payments`, interface `Gateway`): Stripe Checkout via Laravel Cashier (`Billable` user, own signed
  webhook `/payments/stripe/webhook`; Cashier routes off), PayPal Orders v2 (Http client), NestPay/Payten 3D Pay Hosting
  for Serbian banks (hash ver3, bank POSTs to `/payments/nestpay/{order}`; not yet tried on a bank test terminal).
  Keys are encrypted in `payment_gateways`, edited at `/adminportal/payments`; currency + default author share in
  `settings` (`Setting::get/put`). Tests fake Stripe with `Tests\Support\FakeStripeClient`, PayPal with `Http::fake`.
- **Venues** (restaurant/hotel/motel/lodge): owners with a gallery add them (`/venues/create`, dashboard), link them to
  their own galleries; every owner edit → pending, admin publishes (dashboard queue, `/adminportal/venues`). Shown in
  the viewer ("Where to eat and stay", `VenueList.js`) and as square markers on the gallery map. Listing pricing `Setting listing_pricing` = free; "paid" is
  prepared (`Venue::scopeVisible` then needs `paid_until` in the future) but not selectable yet.
- **Admin portal layout**: `layouts/admin.blade.php` (sidebar `admin/nav.blade.php` + topbar, `admin.scss`/`admin.js`,
  no photo background); dashboard tiles in `AdminController::stats`. GDPR admin pages use it via `layouts/gdpr.blade.php`.
- No queue workers, no Redis: file sessions/cache, `QUEUE_CONNECTION=sync`, same as production. The scheduler is
  needed only for the daily GDPR retention task.

| Route | Who | Purpose |
|---|---|---|
| `GET /`, `/geo-galleries`, `/geo-galleries/{slug}`, `/map`, `/competitions`, `/competitions/{id}`, `/competitions/{id}/geo-galleries/{slug}`, `/faq` (+ SR/FR/ES addresses) | anyone | public pages |
| `GET /api/galleries/{slug}`, `/api/map` | anyone | viewer + big map JSON (published only) |
| `/register`, `/login`, `/forgot-password`, `/reset-password/{token}`, `/email/verify…` | guests / auth | accounts |
| `/dashboard`, `/galleries/create`, `/galleries/{slug}/edit`, `/places/{id}/edit`, `POST …/submit` | verified owner | editing |
| `POST /competitions/{id}/entries`, `POST /competitions/{id}/votes` | verified | enter / vote |
| `GET /api/galleries?page=` | anyone | story carousel pages (12, published) |
| `/adminportal/login`, `/adminportal`, `/adminportal/admins`, `/adminportal/galleries`, `/adminportal/users…`, `/adminportal/competitions…`, `/adminportal/faqs…`, `/adminportal/languages…`, `POST /adminportal/galleries/{slug}/approve|reject` | admin | review, galleries, users, competitions, FAQ, translations |
| `/privacy…`, `/privacy-request…`, `/legal/…`, `/adminportal/gdpr…` | user / guest / admin | GDPR (package) |
| `GET /store`, `/store/{product}` (+ SR/FR/ES) | anyone | photo store |
| `GET /cart`, `POST`/`DELETE /cart/items/{product}` | anyone | cart (session) |
| `POST /store/{product}/checkout`, `POST /cart/checkout`, `/payments/{order}/return/{gateway}`, `/purchases…`, `/venues…` | verified | buy, download, venues |
| `POST /payments/stripe/webhook`, `/payments/nestpay/{order}` | gateways | signed callbacks (CSRF-exempt) |
| `/adminportal/products…`, `/store/photos`, `/orders` (+ `POST /orders/{uuid}/refund`), `/earnings`, `/payments`, `/venues…` | admin | store, payments, venues |
| `GET /health` | anyone | deploy smoke test |

## Database

MariaDB 12.3 locally, in CI and in production (checked 2026-12-17): keep migrations on the schema builder.

## CI/CD

Test groups ("celine"): `tests/groups.json` lists every test file under a feature group; `scripts/test-groups.mjs`
runs one, several or all (locally and in CI: `[test: store,auth]` in the commit message / PR title, or a manual run's
"Test groups" input; no flag = all, tags always all; see DEPLOYMENT.md §1). A new test
file must be added to a group (`--check` runs in the lint job).


Same as medical: PR / push to master → lint (report-only) + PHPUnit (Api, Web) + Playwright; tag `vX.Y.Z` (must
equal root `package.json` version) → release check + bundle + SSH deploy to https://geogallery.blazingsun.space.
Claude may push master and release tags here (development repo; the user allowed it 2026-12-17).
