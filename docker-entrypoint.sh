#!/bin/sh
set -eu

php /var/www/html/database/seed-admin.php
exec docker-php-entrypoint "$@"
