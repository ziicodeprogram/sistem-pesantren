FROM php:8.2-apache

# Install system dependencies & PHP extensions required by Yii2 + PostgreSQL (Supabase)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libpq-dev \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_pgsql \
        pgsql \
        intl \
        zip \
        gd \
        opcache \
    && a2enmod rewrite headers \
    && printf "error_reporting = E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED\ndisplay_errors = Off\nmemory_limit = 256M\nupload_max_filesize = 32M\npost_max_size = 32M\n" > /usr/local/etc/php/conf.d/yii-prod.ini \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy composer files first for better Docker layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Copy application source (filtered by .dockerignore)
COPY . .

# Configure Apache vhost & entrypoint
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p frontend/runtime backend/runtime console/runtime frontend/web/assets backend/web/assets \
    && chown -R www-data:www-data frontend/runtime backend/runtime console/runtime frontend/web/assets backend/web/assets

ENV PORT=80
EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
