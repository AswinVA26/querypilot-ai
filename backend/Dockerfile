FROM php:8.3-cli-alpine

RUN apk add --no-cache \
    bash ca-certificates curl git unzip icu-dev libzip-dev oniguruma-dev \
    mariadb-connector-c-dev $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring bcmath intl opcache zip \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader --no-scripts

COPY . .

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

USER www-data

EXPOSE 10000

# Route caching is intentionally omitted because routes/web.php contains a closure.
CMD ["sh", "-c", "php artisan config:cache && php artisan migrate --force && php artisan view:cache && exec php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"]
