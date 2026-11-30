FROM php:8.2-cli

RUN apt-get update && apt-get install -y \
    ca-certificates git unzip libzip-dev libpng-dev libonig-dev libxml2-dev libpq-dev sqlite3 libsqlite3-dev \
    && docker-php-ext-install pdo_mysql pdo_pgsql pdo_sqlite mbstring zip exif pcntl bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-security-blocking \
    || composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

RUN tr -d '\r' < docker-entrypoint.sh > /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 8000
CMD ["/usr/local/bin/docker-entrypoint.sh"]
