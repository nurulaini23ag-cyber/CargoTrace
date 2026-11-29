#!/bin/sh
set -e

cd /var/www/html

# Ensure writable storage, cache, and database directories
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache database
chmod -R 775 storage bootstrap/cache database

# Create SQLite database if using sqlite and file does not exist
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
fi

# Generate APP_KEY dynamically if not provided via Railway environment variables
if [ -z "$APP_KEY" ]; then
    export APP_KEY=$(php artisan key:generate --show --no-interaction)
fi

# Clear stale caches so environment variables take effect
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Wait for MySQL/Postgres if using external DB service on Railway
if [ "${DB_CONNECTION:-sqlite}" != "sqlite" ]; then
    echo "Waiting for database (${DB_CONNECTION}) to be ready..."
    ATTEMPTS=0
    until php -r "
        try {
            \$dsn = '${DB_CONNECTION}:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . getenv('DB_DATABASE');
            new PDO(\$dsn, getenv('DB_USERNAME'), getenv('DB_PASSWORD'), [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable \$e) {
            exit(1);
        }
    " 2>/dev/null; do
        ATTEMPTS=$((ATTEMPTS + 1))
        if [ "$ATTEMPTS" -ge 30 ]; then
            echo "Database connection timed out after 30 attempts, continuing anyway..."
            break
        fi
        sleep 2
    done
fi

# Run database migrations safely
php artisan migrate --force

# Seed initial demo data safely (idempotent firstOrCreate)
echo "Seeding CargoTrace demo and commodity catalog data..."
php artisan db:seed --force

# Start Laravel HTTP server on Railway dynamic PORT
echo "Starting CargoTrace server on port ${PORT:-8080}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
