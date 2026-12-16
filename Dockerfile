FROM composer:2 AS dependencies

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql mbstring fileinfo simplexml \
    && a2enmod rewrite headers

WORKDIR /var/www/html
COPY --from=dependencies /app/vendor ./vendor
COPY . .
COPY docker-entrypoint.sh /usr/local/bin/campus-buzz-entrypoint
RUN chmod +x /usr/local/bin/campus-buzz-entrypoint \
    && mkdir -p storage/profile-images storage/featured-images \
    && chown -R www-data:www-data storage

EXPOSE 80
ENTRYPOINT ["campus-buzz-entrypoint"]
