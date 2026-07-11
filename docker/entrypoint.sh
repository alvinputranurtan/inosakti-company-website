#!/bin/sh
set -eu

mkdir -p /var/www/html/assets/uploads/products/agent
chown -R www-data:www-data /var/www/html/assets/uploads

exec docker-php-entrypoint "$@"
