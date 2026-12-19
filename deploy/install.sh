#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
command -v php >/dev/null
command -v composer >/dev/null
[ -f .env ] || { cp .env.example .env; echo "Configure .env (database, SMTP, URL and moderation secret), then rerun."; exit 1; }
composer install --no-dev --optimize-autoloader
if ! grep -q '^APP_KEY=base64:' .env; then php artisan key:generate --force; fi
mkdir -p storage/app/private storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
php artisan migrate --force
php artisan optimize
echo "Create a superadmin: php artisan contest:admin admin@example.com"
