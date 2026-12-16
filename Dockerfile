FROM php:8.4-cli-alpine

RUN apk add --no-cache \
    bash ca-certificates curl git unzip icu-dev libzip-dev oniguruma-dev \
    mariadb-connector-c-dev $PHPIZE_DEPS \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring bcmath intl opcache zip \
    && apk del $PHPIZE_DEPS

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader --no-scripts

COPY backend/ ./

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

USER www-data
EXPOSE 10000

# Run database migrations after DB_* credentials are configured in Render.
CMD ["sh", "-c", "php artisan config:cache && if [ -n \"${DB_HOST:-}\" ] && [ -n \"${DB_DATABASE:-}\" ] && [ -n \"${DB_USERNAME:-}\" ] && [ -n \"${DB_PASSWORD:-}\" ]; then php artisan migrate --force; else echo 'Database configuration incomplete; skipping migrations until DB_* variables are set.'; fi && php artisan view:cache && exec php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"]
