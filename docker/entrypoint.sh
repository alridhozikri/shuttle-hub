#!/bin/sh
set -e
cd /var/www/html
if [ "$RUN_MIGRATIONS" = "1" ]; then
  php artisan migrate --force --seed
fi
php artisan config:cache || true
exec "$@"
