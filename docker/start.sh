#!/bin/sh
# Prepare the Laravel application: wait for the database, run the migrations
# and clear the caches.
#
# This script is run by supervisor as the "prepare" program. It must exit
# with status 0 so that nginx can start accepting traffic; supervisor keeps
# the container alive on its own.

set -e

cd /var/www/html

# The storage and bootstrap/cache directories must be writable by the
# application user before anything writes to them. This runs first so the
# very first deploy can already write logs and compiled caches.
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

echo "Waiting for the database..."
ATTEMPTS=0
until php -r "new PDO('pgsql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT').';dbname='.getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));" 2>/dev/null; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -ge 30 ]; then
        echo "Database did not become available in time."
        exit 1
    fi
    sleep 2
done

echo "Database is available."

if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "Running migrations..."
    php artisan migrate --force
fi

if [ "$SEED_DEMO_DATA" = "true" ]; then
    echo "Seeding demo data..."
    php artisan db:seed --force
fi

echo "Clearing caches..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Application ready."
