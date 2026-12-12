#!/bin/bash
# Run on the server: ssh hetzner, then  bash /var/www/timeline.app.vjbe.net/deploy.sh
# No node or Vite: the CSS and JS in public/ are served as they are.
set -e

APP=/var/www/timeline.app.vjbe.net
if [ ! -d "$APP" ]; then
    echo "deploy.sh runs on the server, in $APP (see 'Deploying' in README.md)." >&2
    exit 1
fi
cd "$APP"

git pull origin main

composer install --no-dev --optimize-autoloader

touch database/database.sqlite
mkdir -p storage/framework/{sessions,views,cache/data} storage/logs bootstrap/cache

sudo chown -R www-data:www-data storage bootstrap/cache database database/database.sqlite
chmod -R 775 storage bootstrap/cache
chmod 664 database/database.sqlite

php artisan migrate --force

php artisan config:cache
php artisan route:cache
php artisan view:cache
