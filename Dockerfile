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

# Enable HTTPS. No domain is available, so this uses a self-signed ("snakeoil")
# certificate: traffic is encrypted, but browsers show a trust warning. For a
# CA-signed cert (no warning) put a domain in front and use Let's Encrypt/ACM.
RUN apt-get update \
    && apt-get install -y --no-install-recommends ssl-cert \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod ssl \
    && a2ensite default-ssl

WORKDIR /var/www/html

# App source first, then vendor/ from the build stage
COPY . /var/www/html
COPY --from=vendor /app/vendor /var/www/html/vendor

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80 443
