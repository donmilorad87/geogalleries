#!/usr/bin/env bash
# Writes throwaway .env files and a self-signed TLS certificate for the CI Docker stack.
# Only runs in CI (it overwrites .env files). Mail goes to the log (MAIL_MAILER=log in .env.example).
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ "${CI:-}" == "true" ]] || { echo "prepare-env.sh only runs in CI: it would overwrite your local .env files" >&2; exit 1; }

set_value() { # set_value <file> <KEY> <value>
	local file="$1" key="$2" value="$3"
	grep -q "^$key=" "$file" || { echo "$key not found in $file" >&2; exit 1; }
	sed -i "s|^$key=.*|$key=$value|" "$file"
}

cp .env.example .env
set_value .env DB_USERNAME geogalleries
set_value .env DB_PASSWORD geogalleries_secret
set_value .env DB_ROOT_PASSWORD geogalleries_root

app_env=geogalleries.backend/.env
cp geogalleries.backend/.env.example "$app_env"
set_value "$app_env" APP_KEY "base64:$(head -c 32 /dev/urandom | base64)"
set_value "$app_env" DB_PASSWORD geogalleries_secret

# The nginx private key is not in git: create a throwaway one for this run.
openssl req -x509 -nodes -newkey rsa:2048 -days 2 -subj "/CN=local.geogalleries.com" \
	-addext "subjectAltName=DNS:local.geogalleries.com" \
	-keyout Docker/Nginx/ssl/local.geogalleries.com.key -out Docker/Nginx/ssl/local.geogalleries.com.crt 2> /dev/null
echo "CI .env files and TLS certificate written"
