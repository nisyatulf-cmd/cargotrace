@echo off
setlocal
echo ============================================
echo   CargoTrace - Setup and Run Launcher
echo ============================================

cd /d "%~dp0"

if not exist "vendor\autoload.php" (
    echo [1/5] Installing PHP dependencies via Composer...
    composer install --no-security-blocking --no-interaction
    if errorlevel 1 (
        echo Trying standard composer install...
        composer install --no-interaction
    )
    if not exist "vendor\autoload.php" (
        echo ERROR: Composer install failed. Make sure Composer and internet are available.
        pause
        exit /b 1
    )
) else (
    echo [1/5] vendor directory already installed.
)

if not exist ".env" (
    echo [2/5] Creating .env from .env.example...
    copy ".env.example" ".env" >nul
)

findstr /R "^APP_KEY=base64:" ".env" >nul
if errorlevel 1 (
    echo [3/5] Generating APP_KEY...
    php artisan key:generate --ansi
)

echo [4/5] Preparing database and running migrations + seeders...
if exist "C:\xampp\mysql\bin\mysql.exe" (
    C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS cargotrace;" 2>nul
)
php artisan migrate --seed --force
if errorlevel 1 (
    echo.
    echo WARNING: MySQL migration failed. Make sure MySQL ^(e.g. XAMPP MySQL^) is started
    echo and database "cargotrace" exists, or update DB_* settings in .env.
    pause
    exit /b 1
)

echo [5/5] Running automated tests...
php artisan test

echo.
echo Starting CargoTrace server at http://127.0.0.1:8000 ...
start "" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
