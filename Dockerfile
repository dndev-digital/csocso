FROM php:8.4-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libonig-dev libxml2-dev \
    && docker-php-ext-install pdo_mysql intl zip mbstring dom \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ARG APP_UID=1000
ARG APP_GID=1000
RUN groupmod -g ${APP_GID} www-data && usermod -u ${APP_UID} -g ${APP_GID} www-data
WORKDIR /var/www/html
USER www-data
