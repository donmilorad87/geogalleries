FROM php:8.6-fpm

# A package mirror that drops one connection must not fail the whole build: retry each download.
RUN echo 'Acquire::Retries "5";' > /etc/apt/apt.conf.d/80-retries

RUN apt-get update && apt-get install -y \
    git \
    curl \
    unzip \
    mariadb-client \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql mbstring zip intl bcmath gd exif \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Node.js 26 LTS: builds the Vite assets (locally and for the release bundle).
RUN curl -fsSL https://deb.nodesource.com/setup_26.x | bash - \
    && apt-get install -y nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY Docker/Laravel/php.ini /usr/local/etc/php/conf.d/custom.ini

WORKDIR /var/www/html

# Cached layer: only re-runs when composer files change.
COPY geogalleries.backend/composer.json geogalleries.backend/composer.lock ./
RUN composer install --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY geogalleries.backend/ .
RUN composer dump-autoload --optimize \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
