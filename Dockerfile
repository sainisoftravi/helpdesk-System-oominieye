# Stage 1: Build frontend assets with Node.js / Laravel Mix
FROM node:20-alpine AS frontend-builder
WORKDIR /app
COPY package.json webpack.mix.js ./
COPY resources ./resources
COPY public ./public
RUN npm install --no-audit --no-fund && npm run production

# Stage 2: Production PHP 8.4 + Nginx + Supervisor image
FROM php:8.4-fpm-bookworm

# Install system dependencies (nginx, supervisor, git, unzip)
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    supervisor \
    git \
    unzip \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Install required PHP extensions (including imap for PHP 8.4)
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions \
    bcmath \
    ctype \
    curl \
    fileinfo \
    gd \
    iconv \
    imap \
    intl \
    mbstring \
    mysqli \
    opcache \
    pcntl \
    pdo_mysql \
    redis \
    tokenizer \
    xml \
    zip

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy composer files first for better layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --optimize-autoloader

# Copy application source
COPY . .

# Copy compiled frontend assets from Stage 1
COPY --from=frontend-builder /app/public/css ./public/css
COPY --from=frontend-builder /app/public/js ./public/js

# Run post-autoload scripts safely (without needing DB)
RUN composer dump-autoload --optimize --no-dev

# Copy Nginx, PHP, Supervisor, and entrypoint configs
COPY docker/nginx/default.conf /etc/nginx/sites-available/default
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-helpdesk.ini
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Set ownership for web root
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
