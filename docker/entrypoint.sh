#!/usr/bin/env bash
set -e

PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
export PORT

mkdir -p /var/www/html/frontend/runtime /var/www/html/backend/runtime /var/www/html/frontend/web/assets /var/www/html/backend/web/assets
chown -R www-data:www-data /var/www/html/frontend/runtime /var/www/html/backend/runtime /var/www/html/frontend/web/assets /var/www/html/backend/web/assets

exec apache2-foreground
