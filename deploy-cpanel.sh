#!/usr/bin/env bash
# cPanel in-place Laravel deployment for pssauto.rw.
set -euo pipefail
cd /home/pssautor/public_html

# Use cPanel PHP 8.4 and Node 22 where available.
export PATH="/opt/cpanel/ea-php84/root/usr/bin:/opt/cpanel/ea-nodejs22/bin:/opt/cpanel/composer/bin:$PATH"

if [ ! -f .env ]; then
    echo "Create .env from .env.example and configure production database credentials first." >&2
    exit 1
fi
if ! grep -Eq '^APP_ENV=production[[:space:]]*$' .env || ! grep -Eq '^APP_DEBUG=false[[:space:]]*$' .env; then
    echo "Set APP_ENV=production and APP_DEBUG=false in .env before deployment." >&2
    exit 1
fi
command -v php
command -v composer
command -v node
command -v npm
php -v
node -v
node -e 'const [major, minor] = process.versions.node.split(".").map(Number); if (!((major === 20 && minor >= 19) || (major === 22 && minor >= 12) || major >= 23)) { console.error("Vite 7 requires a compatible Node.js version (prefer Node 22.12+)"); process.exit(1); }'

composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R u+rwX storage bootstrap/cache
php artisan config:clear
# Generate a key only if the .env file explicitly contains an empty key.
if grep -Eq '^APP_KEY=[[:space:]]*$' .env; then
    php artisan key:generate --force --no-interaction
elif ! grep -Eq '^APP_KEY=.+$' .env; then
    echo "APP_KEY is missing. Configure the application key before deploying." >&2
    exit 1
fi

if [ -f package-lock.json ]; then
    npm ci --include=dev
else
    npm install --include=dev --no-package-lock
fi
npm run build
# Database migrations are intentionally manual: back up data before applying them.
if [ ! -e public/storage ] && [ ! -L public/storage ]; then
    php artisan storage:link
fi
php artisan config:cache
php artisan view:cache
echo "Build completed. Run php artisan migrate --force after backing up the database, then verify the website."
