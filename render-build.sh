#!/usr/bin/env bash
# Render Build Script for Laravel

set -e

echo "Installing Composer dependencies..."
composer install --no-dev --optimize-autoloader

echo "Generating application key if not set..."
if [ -z "$APP_KEY" ]; then
    php artisan key:generate --force
fi

echo "Caching configuration..."
php artisan config:cache

echo "Caching routes..."
php artisan route:cache

echo "Caching views..."
php artisan view:cache

echo "Creating storage link..."
php artisan storage:link || true

echo "Running migrations..."
php artisan migrate --force

echo "Seeding database..."
php artisan db:seed --force || true

echo "Build completed successfully!"
