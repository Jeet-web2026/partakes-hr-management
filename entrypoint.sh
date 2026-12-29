#!/bin/sh
set -e
cd /app

php artisan storage:link --force
php artisan migrate --force
php artisan db:seed
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec frankenphp php-server --root public/ --listen "0.0.0.0:${PORT:-10000}"
