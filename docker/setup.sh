#!/bin/sh
set -e

# 1. .env
if [ ! -f .env ]; then
    cp .env.example .env
fi

# 2. PHP dependencies
composer install --no-interaction --prefer-dist

# 3. APP_KEY
if ! grep -qE '^APP_KEY=.+' .env; then
    php artisan key:generate --force
fi

# 4. Migrations + storage symlink
php artisan migrate --force
php artisan storage:link >/dev/null 2>&1 || true

echo "Setup complete."