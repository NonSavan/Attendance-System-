#!/bin/sh
set -eu

cd /var/www/html

# Writable runtime directories (persisted through the uams_storage volume).
mkdir -p \
    storage/app/backups \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Wait until PostgreSQL accepts connections.
echo "Waiting for PostgreSQL at ${DB_HOST:-db}:${DB_PORT:-5432}..."
attempt=0
until php -r '
$host = getenv("DB_HOST") ?: "db";
$port = getenv("DB_PORT") ?: "5432";
$db = getenv("DB_DATABASE") ?: "uams";
$user = getenv("DB_USERNAME") ?: "uams";
$pass = getenv("DB_PASSWORD") ?: "";
try {
    new PDO("pgsql:host={$host};port={$port};dbname={$db};connect_timeout=2", $user, $pass);
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "Database not ready: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
'; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
        echo "PostgreSQL is still unreachable after 60 seconds." >&2
        exit 1
    fi
    sleep 2
done

echo "Running database migrations..."
su-exec www-data php artisan migrate --force

if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    echo "Seeding demo data (idempotent)..."
    su-exec www-data php artisan db:seed --force
fi

echo "Caching application configuration, routes and views..."
su-exec www-data php artisan optimize

echo "UAMS is ready. Starting PHP-FPM..."
exec php-fpm
