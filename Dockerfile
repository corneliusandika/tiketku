FROM php:8.3-apache

# Ekstensi PHP yang dibutuhkan TIKETIN, plus klien MariaDB untuk "php spark db:backup"
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN install-php-extensions mysqli intl gd zip opcache pcntl \
    && apt-get update \
    && apt-get install -y --no-install-recommends mariadb-client ca-certificates \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN useradd -m -u 1000 user \
    && a2enmod rewrite remoteip headers \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/tiketin.conf
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini "$PHP_INI_DIR/conf.d/99-tiketin.ini"

# Default ke port 7860 (Hugging Face Spaces) dan izin untuk user non-root (UID 1000)
ARG APP_PORT=7860
ENV PORT=${APP_PORT}
RUN sed -ri "s/^Listen .*/Listen ${APP_PORT}/" /etc/apache2/ports.conf \
    && sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/" /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's/^export APACHE_RUN_USER=.*/export APACHE_RUN_USER=user/; s/^export APACHE_RUN_GROUP=.*/export APACHE_RUN_GROUP=user/' /etc/apache2/envvars \
    && mkdir -p /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chown -R user:user /var/run/apache2 /var/lock/apache2 /var/log/apache2 /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# Library dulu, supaya build ulang cepat kalau yang berubah cuma kode
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p writable/backups writable/cache writable/logs writable/session writable/uploads public/uploads/posters \
    && chown -R user:user writable public/uploads

COPY --chmod=0755 docker/entrypoint.sh docker/scheduler.sh /usr/local/bin/

USER user
EXPOSE 7860

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
