#!/usr/bin/env bash
# PANADA — deploy versi terbaru. Dijalankan oleh pengguna "panada" di server
# (otomatis dari GitHub Actions, atau manual: sudo -u panada bash /var/www/panada/deploy/deploy.sh).
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CABANG="${CABANG:-main}"
PHP_FPM="${PHP_FPM:-php8.4-fpm}"
cd "$APP_DIR"

echo "==> $(date '+%F %T') deploy $(git rev-parse --short HEAD 2>/dev/null) → origin/$CABANG"
git fetch --quiet origin "$CABANG"
SEBELUM="$(git rev-parse HEAD)"
git reset --quiet --hard "origin/$CABANG"
SESUDAH="$(git rev-parse HEAD)"

# Mode Docker (docs/DOCKER.md): bangun ulang image lalu ganti kontainer; migrasi jalan di entrypoint.
if [ -f docker-compose.yml ] && grep -qs '^PANADA_MODE=docker' .env; then
    docker compose build --pull app
    docker compose up -d --remove-orphans
    docker image prune -f >/dev/null
    echo "==> selesai (docker) $(git rev-parse --short HEAD)"
    exit 0
fi

BERUBAH() { [ "$SEBELUM" = "$SESUDAH" ] && return 0; git diff --name-only "$SEBELUM" "$SESUDAH" | grep -qE "$1"; }

if [ ! -d vendor ] || BERUBAH '^composer\.(json|lock)$'; then
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress
fi
if [ ! -d public/build ] || BERUBAH '^(package(-lock)?\.json|vite\.config\.js|resources/(css|js)/)|\.blade\.php$'; then
    npm ci --no-audit --no-fund --loglevel=error
    npm run build
fi

PERLU_MIGRASI=0
php artisan migrate:status --pending 2>/dev/null | grep -q Pending && PERLU_MIGRASI=1 || true
if [ "$PERLU_MIGRASI" = 1 ]; then
    php artisan down --retry=15 --render="errors::503" || true
    php artisan migrate --force
fi

php artisan storage:link 2>/dev/null || true
php artisan optimize:clear >/dev/null
php artisan optimize
php artisan queue:restart
[ "$PERLU_MIGRASI" = 1 ] && php artisan up

sudo -n systemctl reload "$PHP_FPM" 2>/dev/null || echo "(lewati reload $PHP_FPM: tidak ada izin sudo)"
echo "==> selesai: $(git log -1 --format='%h %s')"
