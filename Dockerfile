# Stage 1: Build frontend assets with Vite
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
RUN npm ci

COPY resources ./resources
COPY public ./public

RUN npm run build

# Stage 2: Production PHP-FPM + Nginx + Supervisor + Laravel Reverb image
FROM php:8.2-fpm-bookworm

ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1 \
    PORT=10000 \
    REVERB_SERVER_HOST=127.0.0.1 \
    REVERB_SERVER_PORT=8080

# Install system dependencies, Nginx, Supervisor, envsubst (gettext-base), and PHP extension build libs
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    supervisor \
    gettext-base \
    unzip \
    git \
    curl \
    libcurl4-openssl-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libsqlite3-dev \
    libpq-dev \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        curl \
        mbstring \
        opcache \
        pcntl \
        pdo_mysql \
        pdo_pgsql \
        pdo_sqlite \
        xml \
        zip \
    && rm -rf /var/lib/apt/lists/*

# Install Composer binary from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Production PHP configuration
RUN { \
        echo "expose_php = Off"; \
        echo "memory_limit = 256M"; \
        echo "upload_max_filesize = 20M"; \
        echo "post_max_size = 20M"; \
        echo "max_execution_time = 120"; \
        echo "opcache.enable = 1"; \
        echo "opcache.enable_cli = 0"; \
        echo "opcache.validate_timestamps = 0"; \
        echo "opcache.memory_consumption = 128"; \
        echo "opcache.max_accelerated_files = 10000"; \
    } > /usr/local/etc/php/conf.d/zz-production.ini

WORKDIR /var/www/html

# Copy Composer manifests first for better Docker layer caching
COPY composer.json composer.lock ./

# Copy application source
COPY . .

# Remove default Nginx site so only our templated config is active
RUN rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf

# Install production PHP dependencies from composer.lock
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# Copy built Vite assets from frontend stage
COPY --from=frontend /app/public/build ./public/build

# Ensure required Laravel runtime directories exist with proper permissions
RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Copy deployment configuration files
COPY docker/nginx.conf /etc/nginx/templates/default.conf.template
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Normalize line endings (safe when built from Windows) and make entrypoint executable
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh /etc/nginx/templates/default.conf.template /etc/supervisor/conf.d/supervisord.conf \
    && chmod +x /usr/local/bin/entrypoint.sh

# Render assigns $PORT dynamically at runtime (defaults to 10000)
# Internal Reverb port (REVERB_SERVER_PORT=8080) is intentionally NOT exposed.
EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
