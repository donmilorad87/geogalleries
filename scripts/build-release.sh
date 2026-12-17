#!/usr/bin/env bash
# Builds the production bundle that scripts/deploy.sh uploads:
#   - the files of geogalleries.backend tracked by git at HEAD (never .env, logs or local node_modules)
#   - production composer dependencies and the Vite build (public/build), made with the same PHP 8.6 / Node image the
#     tests ran in (composer.json pins platform.php to 8.5, production's version)
#   - deploy/root.htaccess as the bundle's .htaccess (serves the app from public/)
# Usage: scripts/build-release.sh [output-dir]   (default: release)   Env: PHP_IMAGE (default geogalleries-laravel:ci)
set -euo pipefail
cd "$(dirname "$0")/.."

out="${1:-release}"
image="${PHP_IMAGE:-geogalleries-laravel:ci}"

docker image inspect "$image" > /dev/null 2>&1 \
	|| { echo "Docker image $image not found: build it first (docker build -f Docker/Laravel/Dockerfile -t $image .)" >&2; exit 1; }

rm -rf "$out"
mkdir -p "$out"
git archive --format=tar HEAD geogalleries.backend | tar -x -C "$out" --strip-components=1
cp deploy/root.htaccess "$out/.htaccess"

# --no-scripts: package discovery needs a booted app; deploy.sh runs it on the server after the upload.
# node_modules only exists for the build and is removed again: production serves the compiled public/build.
docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -e npm_config_cache=/tmp/npm -v "$PWD/$out:/app" -w /app "$image" sh -c '
	composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts
	npm ci --no-audit --no-fund
	npm run build
	rm -rf node_modules'

for required in artisan .htaccess public/index.php public/.htaccess vendor/autoload.php public/build/manifest.json; do
	[[ -f "$out/$required" ]] || { echo "Release bundle is incomplete: $required is missing" >&2; exit 1; }
done
[[ ! -e "$out/.env" ]] || { echo "Release bundle must not contain .env" >&2; exit 1; }

files=$(find "$out" -type f | wc -l)
echo "Release bundle ready in $out/: $files files, $(du -sh "$out" | cut -f1)"
