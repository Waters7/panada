# PANADA — image produksi (PHP 8.4-FPM + Nginx + Supervisor, LibreOffice untuk lembar perbaikan).
# Satu image dipakai tiga layanan di docker-compose: app (web), queue, scheduler.

# ---- 1. Dependensi PHP ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# ---- 2. Aset front-end (Tailwind memindai vendor/flux) ----
FROM node:22-bookworm-slim AS aset
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---- 3. Runtime ----
FROM php:8.4-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
        nginx supervisor curl default-mysql-client \
        libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev libicu-dev \
        fonts-dejavu-core libreoffice-writer-nogui unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd intl zip pdo_mysql bcmath exif opcache pcntl \
    && apt-get purge -y --auto-remove libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev libicu-dev \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-panada.ini
COPY docker/nginx.conf /etc/nginx/conf.d/panada.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/panada.conf
COPY docker/entrypoint.sh /usr/local/bin/panada-entrypoint
RUN chmod +x /usr/local/bin/panada-entrypoint

WORKDIR /var/www/panada
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=aset /app/public/build ./public/build
RUN rm -rf storage/app/private/import/* tests .github node_modules \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data bootstrap/cache storage

ENV PANADA_SOFFICE=/usr/bin/soffice \
    PANADA_MYSQLDUMP=/usr/bin/mysqldump \
    PANADA_FONT_DIR=/var/www/panada/storage/fonts \
    HOME=/tmp

EXPOSE 80
ENTRYPOINT ["panada-entrypoint"]
CMD ["web"]
