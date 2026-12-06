# syntax=docker/dockerfile:1

FROM php:8.5-apache-bookworm AS runtime
WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip pcntl \
    && a2enmod rewrite \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN apache2ctl configtest

FROM node:24-bookworm-slim AS node
FROM composer:2 AS composer

FROM runtime AS build
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader

COPY package.json package-lock.json .npmrc ./
RUN npm ci --include=dev

COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && npm run build \
    && test -s public/build/manifest.json \
    && rm -rf node_modules

FROM runtime AS production
COPY --from=build /var/www/html/ ./
RUN chown -R www-data:www-data storage bootstrap/cache
