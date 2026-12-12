#!/usr/bin/env bash
# Local dev server. Sign-in links land in storage/logs/laravel.log (MAIL_MAILER=log).
set -euo pipefail
cd "$(dirname "$0")"
exec php artisan serve "$@"
