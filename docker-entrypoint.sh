#!/bin/bash
set -e

if [ "${FIX_PERMISSIONS:-false}" = "true" ]; then
    echo "Setting application storage permissions..."
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
    chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache
fi

if [ ! -d "/var/www/html/vendor" ] || [ -z "$(ls -A /var/www/html/vendor)" ]; then
    echo "Vendor directory not found or empty. Running composer install..."
    composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "Waiting for database to be ready..."
    for i in $(seq 1 30); do
        if php artisan migrate:status >/dev/null 2>&1; then
            echo "Database is ready."
            break
        fi
        if [ "$i" = "30" ]; then
            echo "Database did not become ready in time."
            exit 1
        fi
        sleep 2
    done

    echo "Running migrations..."
    php artisan migrate --force
fi

if [ "${OPTIMIZE_LARAVEL:-false}" = "true" ]; then
    echo "Optimizing Laravel..."
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

if [ "$#" -gt 0 ]; then
    exec "$@"
fi

echo "Starting Apache..."
exec apache2-foreground
