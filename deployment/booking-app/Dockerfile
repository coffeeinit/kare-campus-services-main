# Dockerfile for Laravel Octane Application (App + Queue + Scheduler)
# Build: docker build -f deployment/booking-app/Dockerfile -t booking-app .
# Runs: Octane server + Queue workers + Scheduler via supervisord

FROM php:8.3-cli-alpine AS base

# Install system dependencies
RUN apk add --no-cache \
    supervisor \
    nginx \
    curl \
    libpq-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    nodejs \
    npm \
    linux-headers \
    $PHPIZE_DEPS

# Install PHP extensions
RUN docker-php-ext-install -j$(nproc) \
    pdo_pgsql \
    pgsql \
    zip \
    opcache \
    pcntl

# Install Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Install Swoole for Octane
RUN pecl install swoole && docker-php-ext-enable swoole

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/booking

# Copy composer files first for caching
COPY composer.json composer.lock ./

# Install PHP dependencies (production)
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# Copy application code
COPY . .

# Build frontend assets
RUN npm ci --ignore-scripts && npm run build

# Set permissions
RUN chown -R www-data:www-data /var/www/booking \
    && chmod -R 755 /var/www/booking/storage /var/www/booking/bootstrap/cache

# Copy supervisor config
COPY deployment/booking-app/supervisord.conf /etc/supervisor/supervisord.conf

# Copy entrypoint
COPY deployment/booking-app/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/supervisord.conf"]