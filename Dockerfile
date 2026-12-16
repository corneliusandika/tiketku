FROM php:8.3-apache

# Ekstensi PHP yang dibutuhkan TIKETIN, plus klien MariaDB untuk "php spark db:backup"
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN install-php-extensions mysqli intl gd zip opcache pcntl \
    && apt-get update \
    && apt-get install -y --no-install-recommends mariadb-client ca-certificates \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN a2enmod rewrite remoteip headers \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/tiketin.conf
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini "$PHP_INI_DIR/conf.d/99-tiketin.ini"

WORKDIR /var/www/html

# Library dulu, supaya build ulang cepat kalau yang berubah cuma kode
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p writable/backups public/uploads/posters \
    && chown -R www-data:www-data writable public/uploads

COPY --chmod=0755 docker/entrypoint.sh docker/scheduler.sh /usr/local/bin/

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
