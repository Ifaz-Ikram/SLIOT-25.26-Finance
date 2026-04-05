#!/bin/bash
set -e

echo "Starting entrypoint script..."

# Ensure storage directories exist and have correct permissions
mkdir -p /app/storage/framework/{sessions,views,cache}
mkdir -p /app/storage/logs
mkdir -p /app/bootstrap/cache

# Set permissions
chown -R www-data:www-data /app/storage /app/bootstrap/cache || true
chmod -R 775 /app/storage /app/bootstrap/cache || true

# Create SQLite database if it doesn't exist
if [ ! -f /app/database/database.sqlite ]; then
    echo "Creating SQLite database file..."
    touch /app/database/database.sqlite
    chown www-data:www-data /app/database/database.sqlite || true
    chmod 664 /app/database/database.sqlite || true
fi

# Ensure database directory has correct permissions
chown -R www-data:www-data /app/database || true
chmod 775 /app/database || true

# Cache configuration (optimize for production)
echo "Caching configuration..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations if environment variable is set
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "Running migrations..."
    php artisan migrate --force
fi

echo "Starting supervisor..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
