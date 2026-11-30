#!/bin/sh
set -e

cd /var/www/html

composer install --no-dev --optimize-autoloader --no-interaction
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
php artisan db:seed --force

chown -R www-data:www-data storage bootstrap/cache

PORT="${PORT:-8080}"
sed "s/__PORT__/${PORT}/" docker/nginx.conf.template > /etc/nginx/http.d/default.conf

php-fpm -D
exec nginx -g 'daemon off;'
