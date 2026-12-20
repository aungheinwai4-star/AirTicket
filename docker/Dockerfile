FROM php:8.3-fpm-bookworm AS php-base

WORKDIR /var/www/html/backend

RUN if [ -f /etc/apt/sources.list ]; then sed -i 's|https*://deb.debian.org|https://cdn-aws.deb.debian.org|g' /etc/apt/sources.list; fi \
    && find /etc/apt/sources.list.d -type f -exec sed -i 's|https*://deb.debian.org|https://cdn-aws.deb.debian.org|g' {} + \
    && apt-get update && apt-get install -y --no-install-recommends \
    libcurl4-openssl-dev \
    libfreetype6-dev \
    libgmp-dev \
    libicu-dev \
    libjpeg62-turbo-dev \
    libonig-dev \
    libpng-dev \
    libzip-dev \
    gosu \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath curl gd gmp intl mbstring pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY docker/entrypoint.sh /usr/local/bin/airticket-entrypoint
COPY . ./

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
    storage/logs bootstrap/cache \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chmod +x /usr/local/bin/airticket-entrypoint

ENTRYPOINT ["/usr/local/bin/airticket-entrypoint"]

FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY resources ./resources
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY --from=php-base /var/www/html/backend/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
    ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN mkdir -p public && npm run build

FROM php-base AS app

COPY --from=frontend /app/public/build ./public/build

RUN chown -R www-data:www-data public/build

EXPOSE 9000

CMD ["php-fpm"]

FROM nginx:stable-alpine AS web

COPY --from=app /var/www/html/backend/public /var/www/html/backend/public
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

EXPOSE 80
