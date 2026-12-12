#!/usr/bin/env bash
# Runs on the server (copied there by first-deploy.sh). First time: clone, .env, key, seed Kepler.
set -euo pipefail
APP=/var/www/timeline.app.vjbe.net
FIRST=0

if [ ! -d "$APP" ]; then
    FIRST=1
    cd /var/www
    git clone -q https://github.com/veazmanov/timeline.git "$APP" 2>/dev/null \
        || { sudo git clone -q https://github.com/veazmanov/timeline.git "$APP" && sudo chown -R "$USER": "$APP"; }
fi
cd "$APP"

if [ ! -f .env ]; then
    cp .env.example .env
    sed -i 's|^APP_ENV=.*|APP_ENV=production|; s|^APP_DEBUG=.*|APP_DEBUG=false|; s|^APP_URL=.*|APP_URL=https://timeline.app.vjbe.net|' .env
    # Same SMTP settings as reps.
    sed -i '/^MAIL_/d' .env
    grep '^MAIL_' /var/www/reps.vjbe.net/.env >> .env
    composer install -q --no-dev --optimize-autoloader
    php artisan key:generate --force
fi

bash deploy.sh

if [ "$FIRST" = 1 ]; then
    sudo -u www-data php artisan db:seed --force
    echo "Seeded Kepler."
fi
rm -f /tmp/timeline-server-setup.sh
echo "Done: https://timeline.app.vjbe.net"
