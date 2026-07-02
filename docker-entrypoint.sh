#!/bin/bash
set -e

echo "Setting permissions..."
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# If vendor directory does not exist or is empty (in case they mounted an empty host folder)
if [ ! -d "/var/www/html/vendor" ] || [ -z "$(ls -A /var/www/html/vendor)" ]; then
    echo "Vendor directory not found or empty. Running composer install..."
    composer install --no-interaction
fi

echo "Waiting for database to be ready..."
sleep 15

echo "Running migrations..."
php artisan migrate --force

echo "Optimizing Laravel..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting Apache..."
exec apache2-foreground
