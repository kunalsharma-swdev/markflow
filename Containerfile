# MarkBase application container (PHP + Apache).
# Used for a consistent, reproducible dev environment via Podman.
FROM php:8.3-apache

# System deps + PHP extensions required by the app (PDO MySQL).
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev unzip git \
    && docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Composer (copied from the official image).
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first (better layer caching).
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --prefer-dist

# Copy the rest of the application.
COPY . .

RUN composer dump-autoload --optimize

# Apache serves the project root on port 80 (mapped to APP_PORT on the host).
EXPOSE 80