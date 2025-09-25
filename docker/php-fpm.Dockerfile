FROM php:8.3-fpm

RUN apt-get update && apt-get install -y \
    git unzip libicu-dev libonig-dev libzip-dev libxml2-dev zlib1g-dev \
    mariadb-client default-mysql-client libpq-dev \
    && docker-php-ext-install pdo_mysql intl pcntl zip opcache

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /srv/app

# Install system dependencies for running tests/tools
RUN pecl install xdebug && docker-php-ext-enable xdebug

# Copy app files
COPY . .

# Install PHP dependencies
RUN composer install --no-dev --optimize-autoloader

# Permissions
RUN chown -R www-data:www-data /srv/app/var

# Expose FPM port
EXPOSE 9000

# Copy app (mounted in compose for dev)
COPY . /srv/app
RUN composer install --no-interaction --prefer-dist --optimize-autoloader

CMD ["php-fpm"]
