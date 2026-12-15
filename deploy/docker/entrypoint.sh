#!/bin/sh
set -eu
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
if [ "${1:-}" = php-fpm ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi
exec "$@"
