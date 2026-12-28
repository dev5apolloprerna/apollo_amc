#!/usr/bin/env bash
# Release script — run as the deploy user from anywhere:  bash /var/www/apollo-amc/backend/deploy/deploy.sh
# Assumes the code is a git checkout at $ROOT with backend/ and web/ folders.
set -euo pipefail

ROOT="${ROOT:-/var/www/apollo-amc}"
API="$ROOT/backend"
WEB="$ROOT/web"
PHP="${PHP:-php}"
SECRET="$(head -c 16 /dev/urandom | od -An -tx1 | tr -d ' \n')"

echo "==> Maintenance mode (bypass: https://<api>/$SECRET)"
cd "$API"
$PHP artisan down --retry=30 --secret="$SECRET" || true

echo "==> Pull code"
cd "$ROOT" && git pull --ff-only

echo "==> Backend"
cd "$API"
composer install --no-dev --optimize-autoloader --no-interaction
$PHP artisan migrate --force
$PHP artisan db:seed --class=PermissionSeeder --force
$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache
$PHP artisan event:cache
$PHP artisan queue:restart

echo "==> Web"
cd "$WEB"
npm ci --no-audit --no-fund
npm run build

echo "==> Live"
cd "$API"
$PHP artisan up
sudo systemctl reload php8.3-fpm || true

echo "==> Checks"
$PHP artisan apollo:doctor --production || echo "!! Fix the items marked above."
