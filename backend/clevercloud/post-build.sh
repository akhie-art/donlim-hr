#!/bin/bash
set -e

cd "$(dirname "$0")/.."

if [ -f package.json ] && command -v npm >/dev/null 2>&1; then
    npm ci --no-audit --no-fund
    npm run build
    rm -f public/hot
fi

STORAGE_TARGET="../storage/app/public"
if [ -n "${CC_FS_BUCKET:-}" ]; then
    MOUNT_REL="${CC_FS_BUCKET%%:*}"
    MOUNT_REL="${MOUNT_REL#/}"
    if [ -n "$MOUNT_REL" ]; then
        STORAGE_TARGET="../$MOUNT_REL"
    fi
else
    mkdir -p storage/app/public
fi
mkdir -p storage/app/private

php artisan filament:assets || true
ln -sfn "$STORAGE_TARGET" public/storage || php artisan storage:link --force || true
php artisan migrate --force
php artisan db:seed --class=PsikotesTemplateSeeder --force || true
php artisan optimize
