#!/usr/bin/env bash
set -e

sed -i "s/80/${PORT:-80}/g" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

# Render's persistent disk is mounted over storage/app/public as root; make it writable for Apache (www-data).
mkdir -p storage/app/public
chown -R www-data:www-data storage/app/public

php artisan storage:link || true

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force

apache2-foreground
