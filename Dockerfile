# ---- Build stage: install PHP dependencies with Composer ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-progress --prefer-dist --optimize-autoloader

# ---- Runtime stage: Apache + PHP ----
FROM php:8.2-apache

# Install the MySQL extension the app uses (mysqli)
RUN docker-php-ext-install mysqli pdo_mysql && docker-php-ext-enable mysqli

# Apache: enable rewrite + headers + sane production php.ini
RUN a2enmod rewrite headers
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php = Off\n' > "$PHP_INI_DIR/conf.d/zz-hardening.ini"

# Enable HTTPS. No domain is available, so this uses a self-signed ("snakeoil")
# certificate: traffic is encrypted, but browsers show a trust warning. For a
# CA-signed cert (no warning) put a domain in front and use Let's Encrypt/ACM.
RUN apt-get update \
    && apt-get install -y --no-install-recommends ssl-cert \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod ssl \
    && a2ensite default-ssl

# Harden TLS: drop the Debian default cipher list (which still allows
# static-RSA key exchange with no forward secrecy, and CBC/SHA-1 suites) down
# to ECDHE + AEAD only, and let the server pick the strongest mutually
# supported suite instead of the client.
RUN printf '%s\n' \
    'SSLProtocol -all +TLSv1.2 +TLSv1.3' \
    'SSLHonorCipherOrder on' \
    'SSLCipherSuite ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384:ECDHE-ECDSA-CHACHA20-POLY1305:ECDHE-RSA-CHACHA20-POLY1305:ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256' \
    'SSLOpenSSLConfCmd Curves X25519:secp256r1' \
    > /etc/apache2/conf-available/ssl-hardening.conf \
    && a2enconf ssl-hardening

# Redirect HTTP -> HTTPS on the port-80 vhost so the secure session cookie
# always works (plain HTTP drops the secure cookie -> broken session + CSRF
# failures). Excludes:
#   - /webhook.php  : Stripe (test mode) calls this over HTTP; it would reject
#                     our self-signed cert over HTTPS.
#   - localhost / 127.0.0.1 : local compose dev maps HTTP to 8080, so leave it.
RUN printf '%s\n' \
    '<VirtualHost *:80>' \
    '    ServerAdmin webmaster@localhost' \
    '    DocumentRoot /var/www/html' \
    '    ErrorLog ${APACHE_LOG_DIR}/error.log' \
    '    CustomLog ${APACHE_LOG_DIR}/access.log combined' \
    '    RewriteEngine On' \
    '    RewriteCond %{HTTP_HOST} !^localhost [NC]' \
    '    RewriteCond %{HTTP_HOST} !^127\.0\.0\.1' \
    '    RewriteCond %{REQUEST_URI} !^/webhook\.php' \
    '    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]' \
    '</VirtualHost>' \
    > /etc/apache2/sites-available/000-default.conf

# Security response headers + version hiding + deny access to sensitive files.
# (HSTS is intentionally NOT set here: with the current self-signed cert it would
# make the browser cert warning non-bypassable and lock users out. Add it once a
# CA-signed cert is in place.)
RUN printf '%s\n' \
    'ServerTokens Prod' \
    'ServerSignature Off' \
    '<IfModule mod_headers.c>' \
    '    Header always set X-Frame-Options "SAMEORIGIN"' \
    '    Header always set X-Content-Type-Options "nosniff"' \
    '    Header always set Referrer-Policy "strict-origin-when-cross-origin"' \
    '    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"' \
    '    Header always unset X-Powered-By' \
    '</IfModule>' \
    '<FilesMatch "^\.">' \
    '    Require all denied' \
    '</FilesMatch>' \
    '<FilesMatch "\.(sql|ya?ml|lock|md|sh|dist|bak|ini)$">' \
    '    Require all denied' \
    '</FilesMatch>' \
    '<FilesMatch "^(Dockerfile|Caddyfile|composer\.(json|lock))$">' \
    '    Require all denied' \
    '</FilesMatch>' \
    > /etc/apache2/conf-available/security.conf \
    && a2enconf security

WORKDIR /var/www/html

# App source first, then vendor/ from the build stage
COPY . /var/www/html
COPY --from=vendor /app/vendor /var/www/html/vendor

# Remove files that must never be web-served and aren't needed at runtime
# (the app runs from PHP + vendor/ only). Defense-in-depth alongside the deny
# rules above, so these are simply not present in the image at all.
RUN rm -rf \
      /var/www/html/db \
      /var/www/html/tests \
      /var/www/html/.github \
      /var/www/html/.git \
      /var/www/html/docker-compose.yml \
      /var/www/html/Dockerfile \
      /var/www/html/Caddyfile \
      /var/www/html/.dockerignore \
      /var/www/html/.env.example \
      /var/www/html/composer.json \
      /var/www/html/composer.lock \
      /var/www/html/phpunit.xml \
      /var/www/html/phpunit.xml.dist

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80 443
