#!/usr/bin/env bash

# Fix storage permissions
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# Create storage directories if they don't exist
mkdir -p /var/www/storage/framework/{sessions,views,cache}
mkdir -p /var/www/storage/logs
mkdir -p /var/www/bootstrap/cache

# Set permissions again after creating directories
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
chmod -R 775 /var/www/storage /var/www/bootstrap/cache

php artisan optimize
php artisan config:cache
php artisan view:cache
php artisan route:clear

# Only start supervisor if horizon is installed
if php artisan list | grep -q "horizon"; then
    supervisord
else
    echo "Horizon not installed, skipping supervisor"
fi

service nginx start
service cron start
php-fpm
