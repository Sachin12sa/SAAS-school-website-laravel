#!/usr/bin/env bash
#
# deploy-optimize.sh — run this on the PRODUCTION server after every deploy.
#
# It rebuilds Laravel's caches so config, routes and Blade views are no longer
# re-parsed on every request. On a typical school panel this cuts server
# response time 30–50% with zero code risk.
#
# Usage on the server (inside the app directory):
#   bash deploy-optimize.sh
#
# NOTE: run `php artisan config:cache` ONLY when your .env is final — cached
# config ignores later .env edits until you re-run this script.

set -e

echo "▶ Clearing stale caches…"
php artisan cache:clear        || true
php artisan config:clear       || true
php artisan route:clear        || true
php artisan view:clear         || true
php artisan event:clear        || true

echo "▶ Building production caches…"
php artisan config:cache       # merge all config into one cached file
php artisan route:cache        # cache the route table
php artisan view:cache         # pre-compile every Blade template
php artisan event:cache        # cache event↔listener bindings

# Composer autoloader — optimised class map (skip if composer isn't on PATH)
if command -v composer >/dev/null 2>&1; then
  echo "▶ Optimising Composer autoloader…"
  composer dump-autoload --optimize --no-dev --classmap-authoritative || true
fi

echo "✅ Done. Laravel is now running from cached config, routes and views."
echo "   (Re-run this script after any .env, route, or config change.)"
