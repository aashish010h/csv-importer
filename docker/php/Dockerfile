# syntax=docker/dockerfile:1

FROM php:8.5-fpm-alpine AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql redis pcntl intl zip bcmath

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
WORKDIR /var/www/html

# ---- Local development only ----
FROM base AS dev

ARG HOST_UID=1000
ARG HOST_GID=1000

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node lives in this image because Vite plugins may call "php artisan"
COPY --from=node:24-alpine /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-alpine /usr/local/lib/node_modules /usr/local/lib/node_modules

RUN apk add --no-cache libstdc++ shadow \
    && ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && groupmod -o -g "$HOST_GID" www-data \
    && usermod -o -u "$HOST_UID" www-data

USER www-data

# ---- PHP packages, without development tools ----
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# Lock files first, so this layer is cached until packages change
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN mkdir -p storage/app/private storage/logs storage/framework/cache/data \
        storage/framework/sessions storage/framework/views bootstrap/cache \
    && composer dump-autoload --no-dev --optimize

# ---- Frontend build ----
FROM node:24-alpine AS assets
WORKDIR /var/www/html
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

# ---- What runs in production: app and queue worker ----
FROM base AS production
COPY docker/php/production.ini /usr/local/etc/php/conf.d/zz-production.ini
# Code stays owned by root, so the app cannot change it
COPY --from=vendor /var/www/html ./
COPY --from=assets /var/www/html/public/build ./public/build
RUN chown -R www-data:www-data storage bootstrap/cache
USER www-data

# ---- Nginx with only the public files ----
FROM nginx:1.30-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=assets /var/www/html/public /var/www/html/public
