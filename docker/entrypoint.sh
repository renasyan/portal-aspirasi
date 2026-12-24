#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Update Apache listening port dynamically for Render
echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure writable directories
mkdir -p storage/framework/sessions \
         storage/framework/views \
         storage/framework/cache/data \
         storage/logs \
         bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Symlink public storage
php artisan storage:link --force || true

# Clear & rebuild Laravel caches with runtime environment variables
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations automatically on deploy
php artisan migrate --force

# Optionally run seeders (set RUN_SEEDER=true in Render env on first deploy)
if [ "${RUN_SEEDER:-false}" = "true" ]; then
    php artisan db:seed --force
fi

exec apache2-foreground
