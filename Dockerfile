FROM php:8.5-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev libicu-dev libonig-dev unzip \
    && docker-php-ext-install intl mbstring pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .

RUN mkdir -p data storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && chmod -R 775 storage bootstrap/cache data

EXPOSE 8000

CMD ["sh", "-c", "test -f .env || cp .env.example .env; php -r \"file_exists('data/database.sqlite') || touch('data/database.sqlite');\"; grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force --no-interaction; php artisan migrate --seed --force --no-interaction && php artisan serve --host=0.0.0.0 --port=8000"]
