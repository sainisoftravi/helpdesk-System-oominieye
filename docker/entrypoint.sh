#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/var/www/html"
cd "$APP_DIR"

# Ensure writable Laravel directories exist (important when PVCs are mounted)
mkdir -p \
    storage/app/public \
    storage/app/attachments \
    storage/backups \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    public/uploads \
    public/lb-faveo/media/company

# Seed default company logo into PVC if empty on a brand-new cluster
if [ -d /opt/helpdesk-defaults/media-company ] && [ -z "$(ls -A public/lb-faveo/media/company 2>/dev/null)" ]; then
    cp -a /opt/helpdesk-defaults/media-company/. public/lb-faveo/media/company/ 2>/dev/null || true
fi

chown -R www-data:www-data storage bootstrap/cache public/uploads public/lb-faveo/media/company
chmod -R 775 storage bootstrap/cache public/uploads public/lb-faveo/media/company

# Persist .env across pod restarts via PVC, or auto-generate when DB_INSTALL=1
if [ -f storage/app/.env ]; then
    [ -n "${APP_URL:-}" ] && sed -i "s|^APP_URL=.*|APP_URL=${APP_URL}|" storage/app/.env
    [ -n "${DB_HOST:-}" ] && sed -i "s|^DB_HOST=.*|DB_HOST=${DB_HOST}|" storage/app/.env
    [ -n "${DB_PORT:-}" ] && sed -i "s|^DB_PORT=.*|DB_PORT=${DB_PORT}|" storage/app/.env
    if grep -q '^DB_READ_HOST=' storage/app/.env; then
        sed -i "s|^DB_READ_HOST=.*|DB_READ_HOST=${DB_READ_HOST:-}|" storage/app/.env
    else
        echo "DB_READ_HOST=${DB_READ_HOST:-}" >> storage/app/.env
    fi
    if grep -q '^DB_READ_PORT=' storage/app/.env; then
        sed -i "s|^DB_READ_PORT=.*|DB_READ_PORT=${DB_READ_PORT:-}|" storage/app/.env
    else
        echo "DB_READ_PORT=${DB_READ_PORT:-}" >> storage/app/.env
    fi
    ln -sf /var/www/html/storage/app/.env /var/www/html/.env
elif [ "${DB_INSTALL:-}" = "1" ]; then
    RESOLVED_APP_KEY="${APP_KEY:-}"
    if [ -z "$RESOLVED_APP_KEY" ] || echo "$RESOLVED_APP_KEY" | grep -q "GENERATE_WITH"; then
        RESOLVED_APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    fi
    cat > /var/www/html/storage/app/.env <<EOF
APP_NAME="${APP_NAME:-oomnieye Helpdesk}"
APP_ENV=${APP_ENV:-production}
APP_KEY=${RESOLVED_APP_KEY}
APP_DEBUG=${APP_DEBUG:-false}
APP_URL=${APP_URL:-http://localhost}
TRUSTED_PROXIES=${TRUSTED_PROXIES:-*}
LOG_CHANNEL=${LOG_CHANNEL:-stderr}
DB_INSTALL=1
DB_CONNECTION=${DB_CONNECTION:-mysql}
DB_HOST=${DB_HOST:-helpdesk-mysql}
DB_PORT=${DB_PORT:-3306}
DB_DATABASE=${DB_DATABASE:-helpdesk}
DB_USERNAME=${DB_USERNAME:-helpdesk}
DB_PASSWORD=${DB_PASSWORD:-}
CACHE_DRIVER=${CACHE_DRIVER:-redis}
SESSION_DRIVER=${SESSION_DRIVER:-redis}
QUEUE_CONNECTION=${QUEUE_CONNECTION:-redis}
REDIS_HOST=${REDIS_HOST:-helpdesk-redis}
REDIS_PORT=${REDIS_PORT:-6379}
EOF
    chown www-data:www-data /var/www/html/storage/app/.env
    ln -sf /var/www/html/storage/app/.env /var/www/html/.env
fi

# Create storage symlink if not present
if [ ! -L public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Auto-run pending additive migrations when starting the main web/php-fpm process
if [ "${DB_INSTALL:-}" = "1" ] && { [ "${1:-}" = "php-fpm" ] || [ "${1:-}" = "/usr/bin/supervisord" ]; }; then
    (
        for i in $(seq 1 15); do
            if php artisan migrate --force --no-interaction >/dev/null 2>&1; then
                break
            fi
            sleep 2
        done
    ) || true
fi

# Cache Laravel config, routes, and views in production for faster request bootstrap
if [ "${APP_ENV:-production}" = "production" ] && { [ "${1:-}" = "php-fpm" ] || [ "${1:-}" = "/usr/bin/supervisord" ]; }; then
    php artisan config:cache --no-interaction >/dev/null 2>&1 || true
    php artisan route:cache --no-interaction >/dev/null 2>&1 || true
    php artisan view:cache --no-interaction >/dev/null 2>&1 || true
fi

exec "$@"
