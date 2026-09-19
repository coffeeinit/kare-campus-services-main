#!/bin/sh
# Entrypoint for booking-app container
# Handles: permissions, migrations, config caching, then starts supervisord

set -e

echo "=== Booking App Entrypoint ==="

# Wait for dependencies
echo "Waiting for pgbouncer..."
until pg_isready -h pgbouncer -p 6432 -U kare_app -d kare_campus -q; do
    sleep 2
done

echo "Waiting for redis..."
until redis-cli -h redis -a "${REDIS_PASSWORD}" ping > /dev/null 2>&1; do
    sleep 2
done

# Ensure storage directories exist and have correct permissions
mkdir -p /var/www/booking/storage/framework/{cache,sessions,views,testing}
mkdir -p /var/www/booking/storage/logs
mkdir -p /var/www/booking/bootstrap/cache
chown -R www-data:www-data /var/www/booking/storage /var/www/booking/bootstrap/cache

# Generate app key if not set (TOML takes precedence, but fallback for dev)
if [ -z "$APP_KEY" ] && [ -z "$APP_APP_KEY" ]; then
    echo "Generating APP_KEY..."
    php artisan key:generate --force
fi

# Run migrations (idempotent)
echo "Running migrations..."
php artisan migrate --force --isolated || true

# Optimize for production
echo "Optimizing application..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Clear any stale compiled classes
php artisan optimize:clear > /dev/null 2>&1 || true
php artisan optimize

echo "=== Starting supervisord ==="
exec "$@"