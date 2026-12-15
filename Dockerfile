# Promote the same tested artifact by digest; PHP and Node dependencies use lockfiles.
FROM docker.io/library/composer:2@sha256:7300b1d7254fa3d1db0d6b30f006f7898fc768f28db6720607cb66e59566032f AS composer-bin

FROM docker.io/library/php:8.4-fpm-alpine3.25@sha256:57e11f3282d8978c74629518f5cce25014e8bd9e82f5d3544ca331950b5573c5 AS php-base
RUN apk upgrade --no-cache \
    && apk add --no-cache nginx libpq icu-libs icu-data-full libzip libpng libjpeg-turbo freetype libwebp \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev icu-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip gd bcmath opcache \
    && apk del .build-deps \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY deploy/docker/php.ini /usr/local/etc/php/conf.d/dapurvilla.ini
COPY deploy/docker/nginx.conf /etc/nginx/nginx.conf
WORKDIR /var/www/html

FROM php-base AS dependencies
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --classmap-authoritative --no-interaction

FROM docker.io/library/node:26-alpine3.25@sha256:86e5f875d14818ce8131f24a3e8936c20694140045b8f03b645e60534852424e AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY vite.config.js ./
COPY resources ./resources
COPY --from=dependencies /var/www/html/vendor ./vendor
COPY app ./app
RUN npm run build

FROM php-base AS runtime
LABEL org.opencontainers.image.source="https://github.com/TRIKARSA/dapurvilla-kelompok-2"
COPY --from=dependencies --chown=www-data:www-data /var/www/html /var/www/html
COPY --from=assets --chown=www-data:www-data /build/public/build ./public/build
COPY deploy/docker/entrypoint.sh /usr/local/bin/dapurvilla-entrypoint
RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs public/images/menu \
    && ln -s /var/www/html/storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache public/images/menu \
    && chmod +x /usr/local/bin/dapurvilla-entrypoint
USER www-data
EXPOSE 9000 8080
HEALTHCHECK --interval=20s --timeout=5s --start-period=30s --retries=3 CMD php /var/www/html/deploy/docker/health.php
ENTRYPOINT ["dapurvilla-entrypoint"]
CMD ["php-fpm"]
