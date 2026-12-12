#!/usr/bin/env bash
# Peran kontainer: web (nginx + php-fpm), queue (pekerja antrean), scheduler (jadwal + cadangan).
set -e
cd /var/www/panada

# Volume storage bisa kosong saat pertama dipasang: siapkan struktur folder.
mkdir -p storage/app/private/import storage/app/public storage/fonts \
         storage/framework/{cache/data,sessions,views} storage/logs
chown -R www-data:www-data storage bootstrap/cache

# Tunggu MySQL siap (hanya untuk peran web/queue/scheduler).
tunggu_db() {
for i in $(seq 1 60); do
  php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT")?:3306), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0);} catch (Throwable $e) { exit(1);}' && break
  echo "Menunggu basis data… ($i)"; sleep 2
done
}

jalankan() { su -s /bin/bash www-data -c "$*"; }

case "${1:-web}" in
  web)
    tunggu_db
    jalankan "php artisan storage:link --force >/dev/null 2>&1 || true"
    if [ "${PANADA_MIGRATE:-true}" = "true" ]; then jalankan "php artisan migrate --force"; fi
    jalankan "php artisan optimize"
    exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
    ;;
  queue)
    tunggu_db
    jalankan "php artisan config:cache && php artisan route:cache && php artisan event:cache"
    exec su -s /bin/bash www-data -c "php artisan queue:work --sleep=3 --tries=3 --max-time=3600"
    ;;
  scheduler)
    tunggu_db
    jalankan "php artisan config:cache && php artisan route:cache && php artisan event:cache"
    exec su -s /bin/bash www-data -c "php artisan schedule:work"
    ;;
  *)
    exec "$@"
    ;;
esac
