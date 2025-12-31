#!/usr/bin/env bash
# Render Start Script for Laravel

set -e

# Run any pending migrations
php artisan migrate --force

# Start the server
php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
