#!/usr/bin/env bash
set -e

sed -i "s/80/${PORT:-80}/g" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force
php artisan db:seed --class=HelpCategorySeeder --force

# Artisan runs as root above, so hand the writable directories back to Apache's user.
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

(while true; do runuser -u www-data -- php /var/www/html/artisan schedule:run >> /dev/stdout 2>&1; sleep 60; done) &

apache2-foreground
