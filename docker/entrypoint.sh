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

chown -R www-data:www-data storage bootstrap/cache public/uploads public/lb-faveo/media/company
chmod -R 775 storage bootstrap/cache public/uploads public/lb-faveo/media/company

# Ensure .env exists if not mounted via ConfigMap/Secret
if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
    chown www-data:www-data .env
fi

# Create storage symlink if not present
if [ ! -L public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

exec "$@"
