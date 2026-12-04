# Công Tín Land (Laravel 12) — PHP 8.4 + Apache in one container. See docker-compose.yml.
FROM php:8.4-apache

# intl gives the admin tables Vietnamese sorting (DataTable falls back to byte order without it).
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl opcache \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-congtinland.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite headers \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/congtinland.conf \
    && a2enconf congtinland

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Dependencies first, so editing app code does not reinstall vendor/.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && mkdir -p storage/app/public storage/app/private storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/congtinland-entrypoint
# The file may arrive with CRLF line endings from a Windows checkout, which breaks the shebang.
RUN sed -i 's/\r$//' /usr/local/bin/congtinland-entrypoint && chmod +x /usr/local/bin/congtinland-entrypoint

EXPOSE 80

HEALTHCHECK --interval=10s --timeout=5s --start-period=60s --retries=6 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/up") === false ? 1 : 0);'

ENTRYPOINT ["congtinland-entrypoint"]
CMD ["apache2-foreground"]
