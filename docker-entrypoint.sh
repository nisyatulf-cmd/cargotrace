#!/bin/sh
set -e

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/testing storage/framework/views storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache

if [ "${DB_CONNECTION}" = "sqlite" ] && [ -n "${DB_DATABASE}" ] && [ "${DB_DATABASE}" != ":memory:" ]; then
    mkdir -p "$(dirname "${DB_DATABASE}")"
    touch "${DB_DATABASE}"
fi

if [ -z "${APP_KEY}" ]; then
    echo "WARNING: APP_KEY is not set; generating an ephemeral key for this container."
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
fi

php artisan config:clear || true
php artisan view:clear || true

php artisan migrate --force

# Seed demo accounts and initial shipments once when the database is empty
if php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
exit(App\Models\User::count() === 0 ? 0 : 1);
'; then
    php artisan db:seed --class=CargoTraceSeeder --force
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
