FROM php:8.3-apache

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y libicu-dev \
    && docker-php-ext-install mysqli intl \
    && a2enmod rewrite

RUN apt-get update && apt-get install -y \
        libjpeg-dev \
        libpng-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Set the working directory
WORKDIR /var/www/html

# Copy project files into the container
COPY . /var/www/html

COPY ./php.ini /usr/local/etc/php/conf.d/custom.ini