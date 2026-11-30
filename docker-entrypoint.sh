#!/bin/sh
set -e

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/testing storage/framework/views storage/logs bootstrap/cache database
chmod -R 777 storage bootstrap/cache database

# 1. Ensure APP_KEY exists
if [ -z "${APP_KEY}" ]; then
    echo "Setting default APP_KEY for deployment..."
    export APP_KEY="base64:X2IHWMsuXBlWYNr1sbYCcbrwBQXQQZWEStBXUiWIsFc="
fi

# 2. Production defaults
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"

# 3. Auto-detect Railway MySQL environment variables if present
if [ -n "${MYSQLHOST}" ]; then
    echo "Found Railway MySQL environment (host: ${MYSQLHOST}). Connecting to MySQL..."
    export DB_CONNECTION="mysql"
    export DB_HOST="${MYSQLHOST}"
    export DB_PORT="${MYSQLPORT:-3306}"
    export DB_DATABASE="${MYSQLDATABASE:-railway}"
    export DB_USERNAME="${MYSQLUSER:-root}"
    export DB_PASSWORD="${MYSQLPASSWORD}"
fi

# 4. If no remote MySQL host is configured (or if host is 127.0.0.1/localhost in container), auto-fallback to SQLite
if [ "${DB_CONNECTION}" != "mysql" ] || [ -z "${DB_HOST}" ] || [ "${DB_HOST}" = "127.0.0.1" ] || [ "${DB_HOST}" = "localhost" ]; then
    echo "No remote MySQL database configured. Automatically falling back to SQLite for zero-config deployment."
    export DB_CONNECTION="sqlite"
    export DB_DATABASE="/var/www/html/database/database.sqlite"
fi

# 5. Create SQLite database file if using SQLite
if [ "${DB_CONNECTION}" = "sqlite" ] && [ -n "${DB_DATABASE}" ] && [ "${DB_DATABASE}" != ":memory:" ]; then
    mkdir -p "$(dirname "${DB_DATABASE}")"
    touch "${DB_DATABASE}"
    chmod 666 "${DB_DATABASE}"
fi

php artisan config:clear || true
php artisan view:clear || true

echo "Running migrations with DB_CONNECTION=${DB_CONNECTION}..."
php artisan migrate --force

# Seed demo accounts and initial shipments once when the database is empty
if php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
exit(App\Models\User::count() === 0 ? 0 : 1);
'; then
    echo "Database is empty. Seeding demo accounts and shipment data..."
    php artisan db:seed --class=CargoTraceSeeder --force
fi

echo "CargoTrace is ready! Starting web server on port ${PORT:-8000}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
