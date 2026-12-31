#!/bin/sh
set -e

# Ensure storage symlink exists
php artisan storage:link --no-interaction || true

# Run database migrations
php artisan migrate --force --no-interaction

# Optionally run initial seeders if RUN_SEEDERS=true
if [ "$RUN_SEEDERS" = "true" ]; then
    php artisan db:seed --class=RolePermissionAndMenuSeeder --force --no-interaction
    php artisan db:seed --class=SuperAdminSeeder --force --no-interaction
fi

# Cache config, routes, and views for production performance
php artisan optimize --no-interaction

# Start Laravel server on Render's assigned PORT
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
