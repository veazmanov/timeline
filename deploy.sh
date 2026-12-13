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

ART="sudo -u www-data php artisan"
$ART package:discover --ansi
$ART migrate --force
$ART config:cache
$ART route:cache
$ART view:cache

# The nightly backup (see README): added to your crontab if it isn't there yet; an existing line is left as it is.
if ! crontab -l 2>/dev/null | grep -q 'timeline:backup'; then
    mkdir -p ~/backups/timeline
    ( crontab -l 2>/dev/null ; echo "17 3 * * * cd $APP && php artisan timeline:backup ~/backups/timeline >> ~/backups/timeline.log 2>&1" ) | crontab -
    echo "Added the nightly backup to your crontab."
fi
