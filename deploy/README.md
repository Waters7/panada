# Deploy PANADA ke server

Alur: **pasang server sekali** → **isi 3 secrets GitHub** → setiap `git push` ke `main` yang lulus tes otomatis ter-deploy.

```
push ke main ──► GitHub Actions "tests" (Pint + Pest, MySQL) ──lulus──► "deploy" ──SSH──► deploy/deploy.sh di server
```

## 1. Pasang server (sekali, sebagai root)

Ubuntu 22.04/24.04. Masuk ke server **sendiri** (SSH), lalu:

```bash
curl -fsSL https://raw.githubusercontent.com/Waters7/panada/main/deploy/setup-server.sh -o setup.sh
sudo DOMAIN=panada.poltekkes-manado.ac.id EMAIL_ADMIN=akademik@poltekkes-manado.ac.id bash setup.sh
```

Skrip memasang Nginx, PHP 8.4-FPM, MySQL 8 (basis data + pengguna dengan kata sandi acak di `/root/panada-db.txt`), Node 22, Composer, Supervisor (2 pekerja antrean), cron (jadwal + cadangan 01.30), LibreOffice, UFW, HTTPS Let's Encrypt, dan pengguna deploy `panada` dengan kunci SSH khusus GitHub Actions. Aman dijalankan ulang.

> **DNS harus mengarah ke IP server ini** sebelum langkah HTTPS. Cek: `dig +short panada.poltekkes-manado.ac.id` harus sama dengan `curl -4 ifconfig.me` di server. Bila server di belakang NAT/proxy kampus, isi `PANADA_TRUSTED_PROXIES` di `.env`.

## 2. Secrets GitHub (sekali)

GitHub → repo **Waters7/panada** → *Settings → Secrets and variables → Actions → New repository secret*:

| Nama | Isi |
|---|---|
| `DEPLOY_HOST` | IP server (dicetak di akhir skrip) |
| `DEPLOY_USER` | `panada` |
| `DEPLOY_KEY` | isi `cat /home/panada/.ssh/github_actions` (seluruhnya, termasuk baris BEGIN/END) |
| `DEPLOY_PORT` | opsional, bila SSH bukan port 22 |

Opsional: *Settings → Environments → produksi* → aktifkan *Required reviewers* bila setiap deploy harus disetujui dulu.

## 3. Setelah terpasang

1. **Huruf ijazah**: salin `segoeui.ttf`, `seguisb.ttf`, `segoeuib.ttf` (dan `PlayfairDisplay-Bold.ttf` bila ada) dari `C:\Windows\Fonts` ke `/var/www/panada/storage/fonts/`. Tanpa ini, draft/cetak memakai DejaVu (posisi tetap, bentuk huruf berbeda).
2. **Akun petugas**: salin daftar pegawai ke `/var/www/panada/storage/app/private/import/pegawai_aktif.xlsx`, lalu
   `sudo -u panada php /var/www/panada/artisan db:seed --class=PetugasSeeder --force`
3. **Email & WA**: isi `MAIL_*`, `PANADA_WA_GATEWAY`, `PANADA_WA_TOKEN`, `PANADA_TRACER_URL` di `/var/www/panada/.env`, lalu `sudo -u panada bash /var/www/panada/deploy/deploy.sh`.
4. **Simpan salinan `.env`** (berisi `APP_KEY` untuk NIK/PIN/tanggal lahir terenkripsi) di tempat aman di luar server.

Contoh salin berkas dari laptop Windows (PowerShell):

```powershell
scp C:\Windows\Fonts\segoeui.ttf C:\Windows\Fonts\seguisb.ttf C:\Windows\Fonts\segoeuib.ttf root@IP_SERVER:/var/www/panada/storage/fonts/
```

## Deploy

- **Otomatis**: push ke `main`; bila tes lulus, deploy jalan (lihat tab *Actions*).
- **Manual dari GitHub**: *Actions → deploy → Run workflow*.
- **Manual di server**: `sudo -u panada bash /var/www/panada/deploy/deploy.sh`

`deploy.sh` mengambil `origin/main`, memasang dependensi hanya bila berubah, build aset bila perlu, menjalankan migrasi (situs masuk mode perawatan hanya bila ada migrasi), cache konfigurasi/rute, dan me-restart antrean.

## Kembali ke versi sebelumnya

```bash
sudo -u panada bash -c 'cd /var/www/panada && git log --oneline -5'
sudo -u panada bash -c 'cd /var/www/panada && git reset --hard <kode_commit> && php artisan optimize && php artisan queue:restart'
```

(Migrasi tidak dibatalkan otomatis; pulihkan dari cadangan bila skema berubah — lihat `docs/PANDUAN-ADMIN.md`.)

## Pemeriksaan cepat

```bash
sudo supervisorctl status            # panada-antrean:* RUNNING
sudo -u panada php /var/www/panada/artisan schedule:list
tail -f /var/www/panada/storage/logs/laravel.log
```
