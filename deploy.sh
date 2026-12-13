#!/bin/bash
# Run on the server: ssh hetzner bash /var/www/timeline.app.vjbe.net/deploy.sh
# No node or Vite: the CSS and JS in public/ are served as they are.
# The web server (www-data) owns storage/, bootstrap/cache and the SQLite file, so artisan runs as www-data;
# the code itself stays yours, so git pull keeps working.
set -e

APP=/var/www/timeline.app.vjbe.net
if [ ! -d "$APP" ]; then
    echo "deploy.sh runs on the server, in $APP (see 'Deploying' in README.md)." >&2
    exit 1
fi
cd "$APP"

# Ask for the sudo password before changing anything, so the site isn't half-updated while you type it.
sudo -v

ART="sudo -u www-data php artisan"
# Maintenance mode while code and database disagree; always back up at the end, even if a step fails.
$ART down --retry=5 || true
trap '$ART up' EXIT

git pull origin main

# --no-scripts: package:discover writes to bootstrap/cache, which www-data owns; it runs below instead.
composer install --no-dev --optimize-autoloader --no-scripts

sudo mkdir -p storage/framework/{sessions,views,cache/data} storage/logs bootstrap/cache
sudo touch database/database.sqlite
# SQLite needs to create journal files next to the database, so www-data may write to the folder (via the group).
sudo chown "$USER":www-data database && sudo chmod 775 database
sudo chown -R www-data:www-data storage bootstrap/cache database/database.sqlite
sudo chmod -R ug+rwX storage bootstrap/cache
sudo chmod 664 database/database.sqlite

$ART package:discover --ansi
$ART migrate --force
$ART config:cache
$ART route:cache
$ART view:cache
