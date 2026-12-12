#!/usr/bin/env bash
# =============================================================================
# PANADA — pasang server sekali jalan (Ubuntu 22.04 / 24.04, dijalankan sebagai root)
#
#   curl -fsSL https://raw.githubusercontent.com/Waters7/panada/main/deploy/setup-server.sh -o setup.sh
#   sudo DOMAIN=panada.poltekkes-manado.ac.id EMAIL_ADMIN=akademik@poltekkes-manado.ac.id bash setup.sh
#
# Yang dipasang: Nginx, PHP 8.4-FPM (+ ekstensi), MySQL 8, Node 22, Composer, Supervisor
# (antrean), cron (jadwal & cadangan harian), LibreOffice (PDF lembar perbaikan), Certbot (HTTPS),
# UFW firewall, pengguna deploy "panada" dengan kunci SSH khusus untuk GitHub Actions.
# Aman dijalankan ulang.
# =============================================================================
set -euo pipefail

DOMAIN="${DOMAIN:-panada.poltekkes-manado.ac.id}"
EMAIL_ADMIN="${EMAIL_ADMIN:-}"
REPO="${REPO:-https://github.com/Waters7/panada.git}"
CABANG="${CABANG:-main}"
APP_DIR="${APP_DIR:-/var/www/panada}"
PENGGUNA="panada"
DB_NAMA="panada"
DB_USER="panada"
PHP="8.4"

[ "$(id -u)" = 0 ] || { echo "Jalankan sebagai root (sudo)."; exit 1; }
langkah() { echo -e "\n\033[1;36m==> $*\033[0m"; }

langkah "Paket sistem"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y software-properties-common ca-certificates curl gnupg git unzip zip acl ufw cron supervisor nginx mysql-server fonts-dejavu-core
apt-get install -y --no-install-recommends libreoffice-writer-nogui || apt-get install -y --no-install-recommends libreoffice-writer
if ! command -v "php$PHP" >/dev/null; then
    add-apt-repository -y ppa:ondrej/php
    apt-get update -y
fi
apt-get install -y "php$PHP-fpm" "php$PHP-cli" "php$PHP-mysql" "php$PHP-mbstring" "php$PHP-xml" "php$PHP-curl" \
    "php$PHP-zip" "php$PHP-gd" "php$PHP-intl" "php$PHP-bcmath" "php$PHP-opcache" "php$PHP-readline"
if ! command -v node >/dev/null || ! node -v | grep -q '^v22'; then
    curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
    apt-get install -y nodejs
fi
if ! command -v composer >/dev/null; then
    curl -fsSL https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

langkah "PHP produksi (OPcache, unggahan 20 MB, zona waktu)"
cat > "/etc/php/$PHP/fpm/conf.d/99-panada.ini" <<INI
upload_max_filesize = 20M
post_max_size = 25M
memory_limit = 512M
max_execution_time = 120
date.timezone = Asia/Makassar
expose_php = Off
opcache.enable = 1
opcache.memory_consumption = 192
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
INI
cp "/etc/php/$PHP/fpm/conf.d/99-panada.ini" "/etc/php/$PHP/cli/conf.d/99-panada.ini"
sed -i 's/^opcache.validate_timestamps.*/opcache.validate_timestamps = 1/' "/etc/php/$PHP/cli/conf.d/99-panada.ini"
sed -i 's/^pm.max_children = .*/pm.max_children = 30/; s/^pm.start_servers = .*/pm.start_servers = 6/; s/^pm.min_spare_servers = .*/pm.min_spare_servers = 4/; s/^pm.max_spare_servers = .*/pm.max_spare_servers = 10/' "/etc/php/$PHP/fpm/pool.d/www.conf"

langkah "Pengguna deploy '$PENGGUNA'"
id "$PENGGUNA" >/dev/null 2>&1 || useradd -m -s /bin/bash -G www-data "$PENGGUNA"
install -d -m 700 -o "$PENGGUNA" -g "$PENGGUNA" "/home/$PENGGUNA/.ssh"
if [ ! -f "/home/$PENGGUNA/.ssh/github_actions" ]; then
    sudo -u "$PENGGUNA" ssh-keygen -t ed25519 -N '' -C "github-actions-panada" -f "/home/$PENGGUNA/.ssh/github_actions" >/dev/null
    cat "/home/$PENGGUNA/.ssh/github_actions.pub" >> "/home/$PENGGUNA/.ssh/authorized_keys"
    chown "$PENGGUNA:$PENGGUNA" "/home/$PENGGUNA/.ssh/authorized_keys"; chmod 600 "/home/$PENGGUNA/.ssh/authorized_keys"
fi
# Pengguna deploy boleh me-reload PHP-FPM & supervisor tanpa kata sandi (hanya perintah ini).
cat > /etc/sudoers.d/panada <<SUDO
$PENGGUNA ALL=(root) NOPASSWD: /usr/bin/systemctl reload php$PHP-fpm, /usr/bin/supervisorctl restart panada-antrean\:*
SUDO
chmod 440 /etc/sudoers.d/panada

langkah "Basis data MySQL"
DB_FILE=/root/panada-db.txt
if [ ! -f "$DB_FILE" ]; then
    DB_PASS="$(openssl rand -base64 24 | tr -d '/+=' | cut -c1-28)"
    mysql -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAMA\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
              CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
              ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
              GRANT ALL PRIVILEGES ON \`$DB_NAMA\`.* TO '$DB_USER'@'localhost';
              GRANT PROCESS ON *.* TO '$DB_USER'@'localhost';
              FLUSH PRIVILEGES;"
    echo "$DB_PASS" > "$DB_FILE"; chmod 600 "$DB_FILE"
fi
DB_PASS="$(cat "$DB_FILE")"

langkah "Kode aplikasi di $APP_DIR"
install -d -o "$PENGGUNA" -g www-data "$APP_DIR"
if [ ! -d "$APP_DIR/.git" ]; then
    sudo -u "$PENGGUNA" git clone --branch "$CABANG" "$REPO" "$APP_DIR"
fi
cd "$APP_DIR"
if [ ! -f .env ]; then
    sudo -u "$PENGGUNA" cp .env.example .env
    sed -i "s|^APP_ENV=.*|APP_ENV=production|; s|^APP_DEBUG=.*|APP_DEBUG=false|; s|^APP_URL=.*|APP_URL=https://$DOMAIN|;
            s|^DB_DATABASE=.*|DB_DATABASE=$DB_NAMA|; s|^DB_USERNAME=.*|DB_USERNAME=$DB_USER|; s|^DB_PASSWORD=.*|DB_PASSWORD=$DB_PASS|;
            s|^PANADA_WAJIB_2FA=.*|PANADA_WAJIB_2FA=true|; s|^PANADA_SOFFICE=.*|PANADA_SOFFICE=/usr/bin/soffice|;
            s|^PANADA_MYSQLDUMP=.*|PANADA_MYSQLDUMP=/usr/bin/mysqldump|" .env
    grep -q '^PANADA_FONT_DIR=' .env || echo "PANADA_FONT_DIR=$APP_DIR/storage/fonts" >> .env
    chmod 640 .env; chown "$PENGGUNA:www-data" .env
    sudo -u "$PENGGUNA" composer install --no-dev --optimize-autoloader --no-interaction
    sudo -u "$PENGGUNA" php artisan key:generate --force
    BARU=1
fi
install -d -o "$PENGGUNA" -g www-data -m 2775 storage/fonts storage/app/private/import storage/app/private/cadangan
setfacl -R -m u:www-data:rwX -m d:u:www-data:rwX storage bootstrap/cache
setfacl -R -m u:"$PENGGUNA":rwX -m d:u:"$PENGGUNA":rwX storage bootstrap/cache

langkah "Nginx ($DOMAIN)"
sed "s|__DOMAIN__|$DOMAIN|g; s|__APP_DIR__|$APP_DIR|g; s|__PHP__|$PHP|g" deploy/nginx-panada.conf > /etc/nginx/sites-available/panada
ln -sf /etc/nginx/sites-available/panada /etc/nginx/sites-enabled/panada
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

langkah "Antrean (supervisor) & jadwal (cron)"
sed "s|__APP_DIR__|$APP_DIR|g; s|__PENGGUNA__|$PENGGUNA|g" deploy/supervisor-panada.conf > /etc/supervisor/conf.d/panada.conf
supervisorctl reread && supervisorctl update
echo "* * * * * $PENGGUNA cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/panada
chmod 644 /etc/cron.d/panada

langkah "Firewall"
ufw allow OpenSSH >/dev/null; ufw allow 'Nginx Full' >/dev/null; ufw --force enable >/dev/null

langkah "Deploy pertama"
sudo -u "$PENGGUNA" bash deploy/deploy.sh
if [ "${BARU:-0}" = 1 ]; then
    sudo -u "$PENGGUNA" php artisan db:seed --force
fi

langkah "HTTPS (Let's Encrypt)"
if [ -n "$EMAIL_ADMIN" ]; then
    apt-get install -y certbot python3-certbot-nginx
    if certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos -m "$EMAIL_ADMIN" --redirect; then
        # Cookie sesi hanya lewat HTTPS setelah sertifikat terpasang.
        grep -q '^SESSION_SECURE_COOKIE=' .env && sed -i 's|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=true|' .env || echo 'SESSION_SECURE_COOKIE=true' >> .env
        sudo -u "$PENGGUNA" php artisan config:cache >/dev/null
    else
        echo "!! Certbot gagal: pastikan DNS $DOMAIN sudah mengarah ke IP server ini, lalu jalankan: certbot --nginx -d $DOMAIN"
    fi
else
    echo "Lewati HTTPS (EMAIL_ADMIN kosong). Nanti: certbot --nginx -d $DOMAIN"
fi

cat <<SELESAI

=====================================================================
 PANADA terpasang di https://$DOMAIN
=====================================================================
 Langkah berikutnya (lihat deploy/README.md):
 1. GitHub → Settings → Secrets and variables → Actions → New secret:
      DEPLOY_HOST = $(curl -fsS4 https://ifconfig.me 2>/dev/null || hostname -I | cut -d' ' -f1)
      DEPLOY_USER = $PENGGUNA
      DEPLOY_KEY  = isi berkas berikut (seluruhnya, termasuk BEGIN/END):
                    cat /home/$PENGGUNA/.ssh/github_actions
 2. Salin huruf Segoe UI dari Windows (C:\\Windows\\Fonts) ke $APP_DIR/storage/fonts:
      segoeui.ttf  seguisb.ttf  segoeuib.ttf
 3. Salin daftar pegawai ke $APP_DIR/storage/app/private/import/pegawai_aktif.xlsx
    lalu: sudo -u $PENGGUNA php $APP_DIR/artisan db:seed --class=PetugasSeeder --force
 4. Isi MAIL_* dan PANADA_WA_* di $APP_DIR/.env, lalu: sudo -u $PENGGUNA bash $APP_DIR/deploy/deploy.sh
 5. SIMPAN SALINAN $APP_DIR/.env (APP_KEY) di tempat aman.
 Kata sandi DB tersimpan di $DB_FILE (hanya root).
=====================================================================
SELESAI
