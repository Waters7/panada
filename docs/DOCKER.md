# Menjalankan PANADA dengan Docker

Satu perintah menyalakan semuanya: **app** (Nginx + PHP 8.4-FPM), **queue** (2 pekerja antrean: notifikasi email/WA), **scheduler** (jadwal + cadangan harian 01.30) dan **db** (MySQL 8.4).

Server produksi: **103.181.182.168** (Ubuntu, sudah ada Nginx). Nginx host memegang port 80/443 + HTTPS (certbot) dan meneruskan domain ke kontainer di `127.0.0.1:8080`.

```
Internet ──443──► Nginx host (certbot) ──► 127.0.0.1:8080 app (nginx+php-fpm) ──► db (MySQL)
                                                  queue ×2, scheduler ──┘     volume: db, storage
```

Server kosong tanpa Nginx? Pakai Caddy bawaan (HTTPS otomatis): hapus baris `APP_PORT` di `.env`, lalu `docker compose --profile caddy up -d`.

Data yang harus dijaga ada di dua volume: `panada_db` (basis data) dan `panada_storage` (berkas unggahan, huruf ijazah, cadangan, log). Image bisa dibangun ulang kapan saja tanpa kehilangan data.

## 1. Pasang di server (sekali)

Masuk ke server sendiri (SSH) dan pastikan DNS `panada.poltekkes-manado.ac.id` sudah mengarah ke IP server (port 80 dan 443 terbuka).

```bash
# Docker
curl -fsSL https://get.docker.com | sh

# Kode
git clone https://github.com/Waters7/panada.git /opt/panada
cd /opt/panada
cp .env.docker.example .env
nano .env          # isi DB_PASSWORD, DB_ROOT_PASSWORD (acak), MAIL_*, WA_*

# Kunci aplikasi (mengenkripsi NIK/PIN/tanggal lahir — SIMPAN salinan .env di tempat aman)
docker compose build
sed -i "s|^APP_KEY=.*|APP_KEY=$(docker compose run --rm --no-deps app php -r 'echo "base64:".base64_encode(random_bytes(32));')|" .env

# Nyalakan (migrasi otomatis saat app mulai)
docker compose up -d
docker compose exec app php artisan db:seed --force     # data master + peran (pertama kali saja)
curl -I http://127.0.0.1:8080/masuk-lulusan             # harus HTTP 200

# Nginx host → kontainer, lalu HTTPS
DOMAIN=panada.poltekkes-manado.ac.id
sed "s/__DOMAIN__/$DOMAIN/g" deploy/nginx-docker-proxy.conf | sudo tee /etc/nginx/sites-available/panada
sudo ln -sf /etc/nginx/sites-available/panada /etc/nginx/sites-enabled/panada
sudo nginx -t && sudo systemctl reload nginx
sudo apt-get install -y certbot python3-certbot-nginx && sudo certbot --nginx -d $DOMAIN
```

Buka `https://panada.poltekkes-manado.ac.id`.

## 2. Berkas yang disalin manual

```bash
# Huruf ijazah (dari C:\Windows\Fonts berlisensi kampus); tanpa ini draft memakai DejaVu
docker compose cp segoeui.ttf  app:/var/www/panada/storage/fonts/
docker compose cp seguisb.ttf  app:/var/www/panada/storage/fonts/
docker compose cp segoeuib.ttf app:/var/www/panada/storage/fonts/

# Akun petugas (NIP) dan ketua jurusan dari DUK pegawai aktif
docker compose cp pegawai_aktif.xlsx app:/var/www/panada/storage/app/private/import/
docker compose exec app php artisan db:seed --class=PetugasSeeder --force
docker compose exec app php artisan db:seed --class=MasterSeeder --force
```

Dari laptop Windows, salin dulu ke server: `scp C:\Windows\Fonts\segoeui.ttf user@IP_SERVER:/opt/panada/`

## 3. Memperbarui (deploy)

Manual di server:

```bash
cd /opt/panada && bash deploy/deploy.sh      # git pull → build image → ganti kontainer
```

Otomatis dari GitHub (setiap push ke `main` yang lulus tes): isi secrets repo **DEPLOY_HOST**, **DEPLOY_USER**, **DEPLOY_KEY** dan **DEPLOY_PATH** = `/opt/panada`. Pengguna SSH tersebut harus anggota grup `docker` (`usermod -aG docker NAMA`) dan pemilik `/opt/panada`. `deploy.sh` mengenali mode Docker dari `PANADA_MODE=docker` di `.env`.

## 4. Perintah harian

| Keperluan | Perintah |
|---|---|
| Status kontainer | `docker compose ps` |
| Log aplikasi | `docker compose logs -f app` · `docker compose exec app tail -f storage/logs/laravel.log` |
| Perintah artisan | `docker compose exec app php artisan …` |
| Cadangan sekarang | `docker compose exec scheduler php artisan panada:cadangan --berkas` |
| Ambil berkas cadangan | `docker compose cp app:/var/www/panada/storage/app/private/cadangan ./cadangan` |
| Masuk MySQL | `docker compose exec db mysql -upanada -p panada` |
| Mode perawatan | `docker compose exec app php artisan down` / `up` |
| Kembali ke versi lama | `git reset --hard <commit> && docker compose up -d --build` |

## Catatan

- Migrasi berjalan otomatis setiap kontainer **app** mulai. Matikan dengan `PANADA_MIGRATE=false` di `.env` bila ingin manual.
- Server di belakang proxy/NAT kampus yang sudah memasang HTTPS: hapus layanan `caddy` dan petakan `ports: ["8080:80"]` pada `app`.
- Jangan pernah menjalankan `docker compose down -v` di produksi — `-v` menghapus volume basis data.
