# ---- Build stage: install PHP dependencies with Composer ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-progress --prefer-dist --optimize-autoloader

# ---- Runtime stage: Apache + PHP ----
FROM php:8.2-apache

# Install the MySQL extension the app uses (mysqli)
RUN docker-php-ext-install mysqli pdo_mysql && docker-php-ext-enable mysqli

# Apache: enable rewrite + sane production php.ini
RUN a2enmod rewrite
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /var/www/html

# App source first, then vendor/ from the build stage
COPY . /var/www/html
COPY --from=vendor /app/vendor /var/www/html/vendor

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
