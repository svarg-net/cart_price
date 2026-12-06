FROM php:8.5-fpm

LABEL org.opencontainers.image.authors="your@email.com"

# Аргументы пользователя (переносим выше, чтобы сразу настроить права)
ARG UID=1000
ARG GID=1000
RUN usermod -u ${UID} www-data && groupmod -g ${GID} www-data

# Системные зависимости
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    curl \
    && rm -rf /var/lib/apt/lists/*

# PHP-расширения
RUN docker-php-ext-install -j$(nproc) \
    zip \
    pdo \
    pdo_mysql \
    intl \
    mbstring \
    xml

# Настройка Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_HOME=/tmp/composer

# Кастомный конфиг PHP
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-custom.ini

WORKDIR /var/www/html

COPY --chown=www-data:www-data api/composer.json api/composer.lock* ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY --chown=www-data:www-data api/ .

# Генерируем оптимизированный автозагрузчик
RUN composer dump-autoload --optimize

USER www-data

EXPOSE 9000
CMD ["php-fpm"]
