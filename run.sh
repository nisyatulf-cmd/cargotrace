#!/usr/bin/env bash
set -e

cd "$(dirname "$0")"

if [ ! -f "vendor/autoload.php" ]; then
  echo "[1/5] Installing PHP dependencies..."
  composer install --no-security-blocking --no-interaction || composer install --no-interaction
fi

if [ ! -f ".env" ]; then
  echo "[2/5] Creating .env from .env.example..."
  cp .env.example .env
fi

if ! grep -q "^APP_KEY=base64:" .env; then
  echo "[3/5] Generating APP_KEY..."
  php artisan key:generate --ansi
fi

echo "[4/5] Running migrations and demo seeders..."
php artisan migrate --seed --force

echo "[5/5] Running automated tests..."
php artisan test

echo "Starting CargoTrace server at http://127.0.0.1:8000 ..."
php artisan serve --host=127.0.0.1 --port=8000
