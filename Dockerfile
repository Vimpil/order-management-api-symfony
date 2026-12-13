FROM php:8.3-fpm
RUN apt-get update \
    && apt-get install -y libicu-dev libzip-dev libxml2-dev zip \
    && docker-php-ext-install intl pdo_mysql soap zip
WORKDIR /var/www/html
COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html
