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
