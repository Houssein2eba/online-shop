#!/bin/sh
set -eu

mkdir -p /var/www/html/public/uploads/products
chown www-data:www-data /var/www/html/public/uploads/products
php /var/www/html/database/seed-admin.php
exec docker-php-entrypoint "$@"
