#!/bin/bash
# Deploy Timeline. Run it from the repo root on your Mac (bin/deploy does the same):
#
#   ./deploy.sh        test, push, then update the server over ssh
#
# On the server it does the server half (pull, install, migrate, cache), so running it there by hand works too.
# No sudo, like Ibid: your user is in the www-data group, which is enough to share storage/ and the database.
set -euo pipefail

REMOTE_HOST="${REMOTE_HOST:-hetzner}"
REMOTE_PATH=/var/www/timeline.app.vjbe.net

bold=$(tput bold 2>/dev/null || true); green=$(tput setaf 2 2>/dev/null || true)
red=$(tput setaf 1 2>/dev/null || true); plain=$(tput sgr0 2>/dev/null || true)
step() { printf '\n%s==> %s%s\n' "$bold" "$1" "$plain"; }
fail() { printf '\n%s%sStopped: %s%s\n' "$bold" "$red" "$1" "$plain" >&2; exit 1; }

# A copy of the database (and any uploaded photos) as it is before this deploy's migrations, apart from the nightly
# ones: one folder per deploy, the last ten kept. No backup, no migration.
backup_first() {
    [ -s database/database.sqlite ] || return 0   # a first install: nothing to lose yet
    local dir="$HOME/backups/timeline/before-deploy"
    local to="$dir/$(date +%Y-%m-%d_%H%M%S)"
    php artisan timeline:backup "$to" || fail "the backup failed, so the database was not migrated. The new code is in place: fix this and deploy again."
    ls -1d "$dir"/????-??-??_?????? | sort -r | tail -n +11 | xargs -r rm -rf --
}

on_server() {
    cd "$REMOTE_PATH"
    if [ "${1:-}" != "pulled" ]; then
        step "Pulling the code"
        git pull --ff-only origin main
        exec bash ./deploy.sh server pulled   # carry on with the version just pulled
    fi

    # Maintenance mode while code and database may disagree; always back up at the end, even if a step fails.
    php artisan down --retry=5 >/dev/null 2>&1 || true
    trap 'php artisan up >/dev/null 2>&1 || true' EXIT

    step "Installing PHP packages"
    composer install --no-dev --optimize-autoloader --no-interaction --quiet

    # The SQLite database and storage dirs can be missing from a fresh checkout (only .gitignore files are tracked).
    touch database/database.sqlite
    mkdir -p storage/framework/{sessions,views,cache/data} storage/logs bootstrap/cache

    step "Backing up the database"
    backup_first

    step "Migrating and caching"
    php artisan migrate --force
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache

    # The web server (www-data) needs to write storage, the cache and the database (SQLite also writes
    # journal files next to it). Files the web server created are already its own, so skip errors on those.
    chgrp -R www-data storage bootstrap/cache database 2>/dev/null || true
    chmod -R g+w storage bootstrap/cache database 2>/dev/null || true

    # The nightly backup (see README): added to your crontab if it isn't there yet; an existing line is left as it is.
    if ! crontab -l 2>/dev/null | grep -q 'timeline:backup'; then
        mkdir -p ~/backups/timeline
        ( crontab -l 2>/dev/null || true; echo "17 3 * * * cd $REMOTE_PATH && php artisan timeline:backup ~/backups/timeline >> ~/backups/timeline.log 2>&1" ) | crontab -
        step "Added the nightly backup to your crontab"
    fi
}

# On the server itself, or called by the Mac half below.
if [ "${1:-}" = server ] || [ "$(cd "$(dirname "$0")" && pwd -P)" = "$REMOTE_PATH" ]; then
    [ "${1:-}" = server ] && shift
    on_server "$@"
    printf '\n%s%sServer updated.%s\n' "$bold" "$green" "$plain"
    exit 0
fi

cd "$(dirname "$0")"
[ "$(git branch --show-current)" = main ] || fail "you're not on main."
[ -z "$(git status --porcelain)" ] || fail "there are uncommitted changes. Commit them (or stash) first."

step "Running tests"
composer test

step "Pushing the code"
git push origin main

ssh "$REMOTE_HOST" "cd $REMOTE_PATH && bash ./deploy.sh server" || fail "the server half went wrong (see its output)."

printf '\n%s%sDeployed:%s https://timeline.app.vjbe.net\n' "$bold" "$green" "$plain"
curl -sS -o /dev/null -w "https://timeline.app.vjbe.net/ -> HTTP %{http_code}\n" https://timeline.app.vjbe.net/ || true
