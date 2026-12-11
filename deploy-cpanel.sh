#!/usr/bin/env bash
# Run once per release through cPanel Git Version Control (Deploy HEAD Commit).
set -euo pipefail
umask 027
REPO="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)"
BASE=/home/pssautor/pssauto
WEB=/home/pssautor/public_html
export PATH="/opt/cpanel/ea-php85/root/usr/bin:/opt/cpanel/composer/bin:$PATH"
PHP=/opt/cpanel/ea-php85/root/usr/bin/php
echo "Repository: $REPO"
test "$REPO" = /home/pssautor/repositories/pssauto || { echo 'Unexpected repository path.' >&2; exit 1; }
test -x "$PHP" || { echo "PHP executable is unavailable: $PHP" >&2; exit 1; }
for tool in git tar rsync unzip flock; do
  command -v "$tool" || { echo "Required deployment tool is unavailable: $tool" >&2; exit 1; }
done
COMPOSER=/opt/cpanel/composer/bin/composer
if [ ! -f "$COMPOSER" ]; then COMPOSER=/home/pssautor/aima-composer.phar; fi
test -f "$COMPOSER" || { echo 'Install Composer in the private account directory.' >&2; exit 1; }
mkdir -p "$BASE/releases" "$BASE/shared/storage" "$BASE/backups"
exec 9>"$BASE/deploy.lock"
flock -n 9 || { echo 'Another deployment is running.' >&2; exit 1; }
if [ ! -f "$BASE/shared/.env" ] && [ -f /home/pssautor/aima-production.env ]; then
  install -m 600 /home/pssautor/aima-production.env "$BASE/shared/.env"
fi
test -f "$BASE/shared/.env" || { echo 'Private production environment is missing.' >&2; exit 1; }
grep -Eq '^APP_ENV=production$' "$BASE/shared/.env"
grep -Eq '^APP_DEBUG=false$' "$BASE/shared/.env"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
SHA="$(git -C "$REPO" rev-parse --short=12 HEAD)"
RELEASE="$BASE/releases/$STAMP-$SHA"
BACKUP="$BASE/backups/$STAMP-$SHA"
mkdir -p "$RELEASE" "$BACKUP"
# Preserve the main site without touching the subdomain.
tar -czf "$BACKUP/previous-webroot.tar.gz" -C "$WEB" --exclude=./mys.pssauto.rw .
if [ -L "$BASE/current" ]; then readlink "$BASE/current" > "$BACKUP/previous-release"; fi
git -C "$REPO" archive HEAD | tar -x -C "$RELEASE"
ln -s "$BASE/shared/.env" "$RELEASE/.env"
# git archive creates only this new release; storage becomes a shared persistent directory.
test "$RELEASE" = "$BASE/releases/$STAMP-$SHA"
rm -rf -- "$RELEASE/storage"
ln -s "$BASE/shared/storage" "$RELEASE/storage"
mkdir -p "$RELEASE/bootstrap/cache" "$BASE/shared/storage/app/public" \
  "$BASE/shared/storage/framework/cache/data" "$BASE/shared/storage/framework/sessions" \
  "$BASE/shared/storage/framework/views" "$BASE/shared/storage/logs"
chmod -R u+rwX,go+rX "$BASE/shared/storage" "$RELEASE/bootstrap/cache"
chmod 600 "$BASE/shared/.env"
if [ -f /home/pssautor/aima-initial-uploads.zip ]; then
  unzip -n -q /home/pssautor/aima-initial-uploads.zip -d "$BASE/shared/storage/app/public"
  mv /home/pssautor/aima-initial-uploads.zip "$BACKUP/initial-uploads.zip"
fi
cd "$RELEASE"
"$PHP" "$COMPOSER" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
test -f public/build/manifest.json
"$PHP" deployment/prepare.php "$BACKUP"
"$PHP" artisan migrate --force --no-interaction
"$PHP" artisan config:cache
"$PHP" artisan view:cache
"$PHP" artisan route:list --except-vendor > "$BACKUP/routes.txt"
if [ -d "$WEB/storage/app/public" ] && [ ! -L "$WEB/storage" ]; then
  rsync -a --ignore-existing "$WEB/storage/app/public/" "$BASE/shared/storage/app/public/"
fi
rsync -a public/ "$WEB/" --exclude=index.php --exclude=.htaccess --exclude=storage
if [ -d "$WEB/storage" ] && [ ! -L "$WEB/storage" ]; then
  mv -- "$WEB/storage" "$BACKUP/legacy-storage"
fi
if [ ! -e "$WEB/storage" ] && [ ! -L "$WEB/storage" ]; then
  ln -s "$BASE/shared/storage/app/public" "$WEB/storage"
fi
ln -s "$RELEASE" "$BASE/current.next"
mv -Tf -- "$BASE/current.next" "$BASE/current"
cp deployment/webroot.htaccess "$WEB/.htaccess.new"
mv -f -- "$WEB/.htaccess.new" "$WEB/.htaccess"
cp deployment/webroot.php "$WEB/index.php.new"
mv -f -- "$WEB/index.php.new" "$WEB/index.php"
"$PHP" artisan queue:restart
printf '%s\n' "$SHA" > "$BASE/deployed-commit"
# The permanent environment is already installed with mode 600 outside public_html.
if [ -f /home/pssautor/aima-production.env ]; then rm -- /home/pssautor/aima-production.env; fi
echo "Deployment complete: $SHA. Backup: $BACKUP"
