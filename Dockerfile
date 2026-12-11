FROM php:8.3-apache

# Install dependensi sistem, ca-certificates (wajib untuk TLS TiDB Cloud), dan ekstensi PHP
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       ca-certificates \
       git \
       unzip \
       libzip-dev \
       libicu-dev \
       libpng-dev \
       libjpeg62-turbo-dev \
       libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo_mysql gd bcmath zip intl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Arahkan DocumentRoot Apache ke folder /public milik Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Salin composer terlebih dahulu agar layer cache Docker lebih cepat
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts

# Salin seluruh kode aplikasi
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chmod +x /var/www/html/docker/entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
