# Panduan Admin PANADA

Panduan untuk petugas (super admin, admin direktorat, admin jurusan, admin tracer, pimpinan) dan pengelola server.

## 1. Masuk dan akun

- Alamat masuk petugas: `/login`. **Masuk dengan NIP** (18 digit; spasi boleh). Akun lama tanpa NIP masih bisa memakai email.
- **Login pertama:** kata sandi = NIP. PANADA langsung meminta kata sandi baru (minimal 8 karakter, tidak boleh sama dengan NIP). Semua menu terkunci sampai diganti.
- Setelah itu PANADA meminta **2FA** (aplikasi autentikator seperti Google Authenticator). Simpan kode pemulihan.
- Lupa kata sandi: minta super admin membuka **Pengguna → Setel ulang sandi**. Kata sandi kembali = NIP dan wajib diganti lagi.
- Lulusan tidak memakai akun: mereka masuk di `/masuk-lulusan` dengan NIM + tanggal lahir.

### Mengelola akun (super admin)

Menu **Pengguna**: isi nama, NIP, email (opsional), lalu centang satu atau beberapa peran. Bila peran *Admin Jurusan* dicentang, pilih jurusannya. Akun baru otomatis berkata sandi awal = NIP.

Satu akun boleh punya beberapa peran; hak aksesnya digabung. Contoh: Admin Direktorat + Admin Jurusan Gizi melihat semua jurusan (hak direktorat lebih luas).

Akun petugas asli dibuat dengan seeder (lihat §6): `php artisan db:seed --class=PetugasSeeder`.

## 2. Hak akses per peran

| Menu | Super Admin | Admin Direktorat | Admin Jurusan | Admin Tracer | Pimpinan |
|---|:-:|:-:|:-:|:-:|:-:|
| Dasbor | ✔ | ✔ | ✔ (jurusannya) | – (langsung ke Tracer) | ✔ |
| Status ijazah | ✔ | ✔ | lihat, jurusannya | – | lihat |
| Data master | kelola | kelola | lihat | – | lihat |
| Verifikasi draft | ✔ | ✔ | ✔ jurusannya | – | – |
| Calon wisudawan: input & ajukan | ✔ | ✔ | jurusannya | – | – |
| Calon wisudawan: validasi | ✔ | ✔ | – | – | – |
| Impor data (langsung ke lulusan) | ✔ | ✔ | – | – | – |
| Cetak ijazah, ubah tahap setelah Tercetak | ✔ | ✔ | – | – | – |
| Tanda terima | ✔ | ✔ | – | – | – |
| Perbaikan ijazah | ✔ | ✔ | – | – | – |
| Sumpah profesi | ✔ | ✔ | – | – | – |
| Tracer study | ✔ | ✔ | – | ✔ | – |
| Buku alumni | kelola | kelola | baca | baca | baca |
| Tambah kuota tampil draft | ✔ | ✔ | ✔ jurusannya | – | – |
| Pengguna, Hak Akses & Peran, Integrasi Aplikasi | ✔ | – | – | – | – |

Tabel di atas adalah pengaturan **bawaan**. Super admin bisa mengubahnya di menu **Pengaturan → Hak Akses & Peran**:

- Centang/hapus centang hak akses per peran, lalu **Simpan hak akses**. Berlaku langsung, tercatat di log aktivitas.
- **Tambah peran** (mis. "Operator Prodi"), boleh menyalin hak dari peran lain, lalu tetapkan ke akun di menu **Pengguna**.
- Peran tanpa hak **Semua jurusan** hanya melihat lulusan jurusan yang dipilih pada akun (menu Pengguna meminta jurusan).
- Peran buatan bisa dihapus bila tidak dipakai akun mana pun; peran bawaan tidak bisa dihapus. Super admin selalu memiliki semua hak.
- **Tambah kuota tampil draft** kini bawaan juga untuk admin jurusan (jurusannya sendiri), alasan wajib.

Pemetaan bawaan diuji otomatis di `tests/Feature/AuditAksesTest.php`. Tes juga gagal bila ada rute `admin.*` baru tanpa auth, 2FA, peran petugas, dan hak akses.

## 3. Alur kerja harian

1. **Calon wisudawan**: admin jurusan mengisi satu per satu atau mengunggah template Excel di menu *Calon Wisudawan*, lalu memilih dan menekan *Ajukan*. Admin direktorat menyetujui ke gelombang tujuan (data menjadi lulusan) atau mengembalikan dengan catatan. **Impor** Excel langsung ke data lulusan (menu Impor Yudisium) hanya untuk direktorat. Baca laporan impor: baris ditolak/ditandai harus diperbaiki di Excel lalu diimpor ulang.
2. **Lulusan** membuka draft (kuota 2 kali), memeriksa, lalu mengirim. Notifikasi tidak dikirim untuk ini.
3. **Admin jurusan** memverifikasi: setujui atau kembalikan dengan catatan. Saat dikembalikan, lulusan menerima notifikasi email/WA.
4. **Direktorat** mencetak (hanya yang lolos syarat *Siap cetak*), lalu memajukan tahap: Tercetak → TTD Kajur → TTD Direktur → **Siap diambil**. Pada *Siap diambil*, lulusan otomatis menerima email/WA.
5. **Penyerahan** lewat menu Tanda Terima, oleh lulusan + TTD petugas, atau massal saat wisuda (wajib unggah daftar terima).
6. **Perbaikan ijazah**: cari NIM, isi PIN baru dan baris Tertulis/Seharusnya, unduh lembar (PDF/DOCX), majukan tahapnya.
7. **Tracer**: impor ekspor kuesioner Kemenkes, cek tab *Perlu konfirmasi* (dikelompokkan per tahun angkatan dari digit ke-8 dan 9 NIM), kirim pengingat ke yang belum mengisi, unduh rekap .xlsx atau daftar *Belum mengisi* saja (.xlsx, mengikuti saringan). Alumni yang menjawab lewat telepon/WA diisikan petugas di *Isi manual* (bawaan lulusan 2025, `PANADA_TRACER_TAHUN_SURVEI`) lalu diunduh sebagai templat resmi SI-Poltekkes. Alumni juga bisa mengisi sendiri tanpa login di `/isi-tracer`; hasilnya terpisah di *Kiriman tanpa login* (tautan, QR, buka/tutup, penanda duplikat, unduhan sendiri) dan tidak masuk rekap. Untuk lulusan yang ada di PANADA, jawabannya juga ikut rekap.
8. **Sumpah profesi**: rohaniwan, wakil/organisasi profesi, tanda tangan, tanggal, dan nomor surat diatur di *Format Sumprof* untuk **setiap gelombang**, sehingga naskah tahun atau tahap lama tetap tercetak seperti aslinya. Untuk gelombang baru, salin format gelombang sebelumnya lalu ganti nama yang berbeda; yudisium yang diwisuda bersama bisa disamakan sekali simpan. *Cetak draf* di menu Sumpah Profesi tersedia untuk setiap yudisium (nomor surat dikosongkan `PP.07.02/F.XXX/ … /tahun`, bertanda DRAF, tanpa gambar tanda tangan). Untuk acara: buat acara, pilih prodi/tahun lulus, unduh naskah per agama, berita acara, sertifikat, daftar hadir, kartu QR.
9. **Buku alumni**: atur sambutan, terbitkan per tahun, unduh PDF cetak.

### Tuntun saya

Tombol **Tuntun saya** di menu samping (di HP: di menu atas) membuka panduan langkah demi langkah: *Verifikasi draft*, *Isi PIN ijazah*, *Cetak ijazah*, *Tanda terima di loket*, *Tanda terima wisuda massal*, dan *Setting sumpah profesi*. Yang tampil mengikuti hak akses. Panel menyorot bagian yang dimaksud, berlanjut saat pindah halaman, dan berhenti bila ditekan **Tutup**. Panduan tidak menekan tombol atau mengubah data. Isinya diatur di `App\Support\PanduanPetugas`.

## 4. Notifikasi (email & WA)

- Dikirim lewat **antrean** (`App\Jobs\KirimNotifikasi`), 3 kali coba. Hasil tercatat di riwayat proses lulusan ("Notifikasi dikirim").
- Email: atur `MAIL_*` di `.env` (SMTP kampus).
- WA: isi `PANADA_WA_GATEWAY` (URL kirim gateway bergaya Fonnte/Wablas) dan `PANADA_WA_TOKEN`. Kosong = WA tidak dikirim otomatis; admin tracer masih bisa memakai tombol wa.me.
- Templat pengingat tracer diubah di menu Tracer → Belum mengisi → Templat pesan.

## 5. Server produksi

### Kebutuhan

PHP 8.3+ (ekstensi gd, intl, zip, mbstring, pdo_mysql, bcmath), MySQL 8 / MariaDB 10.11, Composer, Node 20+ (hanya untuk build), `mysqldump`, nginx/Apache dengan HTTPS.

### Pemasangan

```bash
git clone https://github.com/Waters7/panada.git && cd panada
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
# isi .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://..., DB_*, MAIL_*, PANADA_*
php artisan migrate --force
php artisan db:seed --force                 # master prodi, peran, akun petugas (perlu pegawai_aktif.xlsx)
php artisan storage:link
npm ci && npm run build
php artisan optimize
```

Taruh daftar pegawai di `storage/app/private/import/pegawai_aktif.xlsx` sebelum seeder (jangan di-commit).

`APP_KEY` mengenkripsi NIK, PIN, dan tanggal lahir. **Simpan salinan `.env` di tempat aman.** Bila `APP_KEY` hilang, data terenkripsi tidak bisa dibaca lagi, termasuk dari cadangan.

### Proses latar (wajib)

Cron, satu baris:

```
* * * * * cd /var/www/panada && php artisan schedule:run >> /dev/null 2>&1
```

Pekerja antrean (supervisor/systemd), untuk notifikasi, pengingat tracer, dan impor:

```
php artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

Setelah setiap pembaruan kode: `php artisan migrate --force && php artisan optimize && php artisan queue:restart`.

### Cadangan harian

- Terjadwal **01.30**: `php artisan panada:cadangan --berkas`. Isinya `panada-YYYYMMDD-HHMMSS.sql.gz` (basis data) dan `panada-berkas-….zip` (TTD, foto, bukti, tanda terima; tanpa folder impor).
- Lokasi: `storage/app/private/cadangan` (atur `PANADA_CADANGAN_DIR`). Disimpan `PANADA_CADANGAN_HARI` hari (bawaan 14).
- **Salin ke luar server** (NAS/drive kampus) secara berkala; cadangan di server yang sama tidak menolong bila disk rusak.
- Pulihkan:

```bash
gunzip -c panada-20261212-013000.sql.gz | mysql -u root panada
unzip panada-berkas-20261212-013000.zip -d storage/app/private
```

Uji pemulihan ke basis data lain sebulan sekali.

### Saat pengumuman (lonjakan login)

- Batas gagal masuk lulusan: 5 kali per NIM (15 menit) dan `PANADA_LOGIN_MAKS_PER_IP` (60) per IP. Batas per IP sengaja longgar karena banyak lulusan memakai IP NAT yang sama.
- Cek status publik: `PANADA_CEK_STATUS_PER_IP` (300/menit) per IP.
- Bila di belakang reverse proxy, isi `PANADA_TRUSTED_PROXIES` agar IP asli terbaca. Tanpa itu, semua pengguna terlihat dari satu IP.
- Uji beban di **server staging** dengan salinan data:

```bash
php artisan panada:uji-beban https://staging.panada... --pengguna=200 --serentak=25
```

Alurnya: buka masuk → kirim NIM + tanggal lahir → buka draft → cek status. Hasilnya p50/p95 per langkah. Perintah ini menolak berjalan di `APP_ENV=production` kecuali dengan `--paksa`.

Rekomendasi: `SESSION_DRIVER=database` atau redis, `CACHE_STORE=redis` bila ada, OPcache aktif, PHP-FPM `pm.max_children` ≥ 20.

### PWA

PANADA bisa dipasang di HP ("Tambahkan ke layar utama"). Service worker hanya menyimpan aset statis. Halaman, PDF, dan foto (data pribadi) tidak pernah disimpan di cache HP. Saat offline tampil halaman "Tidak ada koneksi".

### Keamanan

- `APP_DEBUG=false` di produksi.
- Semua halaman berheader `X-Frame-Options`, `nosniff`, `Referrer-Policy`, dan HSTS pada HTTPS. Halaman yang memerlukan login dikirim `Cache-Control: private, no-store`.
- Berkas asli kampus (SK, Excel ijazah, ekspor tracer, daftar pegawai) hanya di `storage/app/private/import/`, tidak pernah di-commit.
- Log aktivitas (spatie activitylog) mencatat ganti kata sandi, setel ulang, perubahan tahap, dan reset kuota.

## 6. Seeder

| Seeder | Isi | Kapan |
|---|---|---|
| `MasterSeeder` | jurusan, prodi, data master | selalu |
| `PeranSeeder` | 5 peran | selalu |
| `PetugasSeeder` | akun petugas asli; NIP dibaca dari `pegawai_aktif.xlsx` | produksi & lokal |
| `DemoSeeder` | lulusan/akun fiktif @panada.test | hanya `APP_ENV=local` |

`PetugasSeeder` aman dijalankan ulang: akun yang ada hanya diperbarui nama/peran/jurusan, kata sandinya tidak diubah. Untuk menambah petugas, tambahkan baris di `PetugasSeeder::DAFTAR` (pola nama → peran, jurusan) atau buat lewat menu Pengguna.

## Tahun data dan arsip

Menu **Data → Tahun Data**. Tidak ada data yang dihapus; tahun lama tetap dibuka lewat pilihan tahun/gelombang.

1. **Yang belum selesai**: daftar lulusan per sisa pekerjaan. *Unduh rekap Excel* berisi semua lulusan tahun itu (tanpa NIK, PIN, tanggal lahir).
2. **Buat arsip**: salinan permanen basis data + berkas di `storage/app/private/arsip/{tahun}` (perintah: `php artisan panada:cadangan --arsip=2026`). Salin juga ke luar server.
3. **Siapkan wadah**: membuat gelombang tahun berikutnya dengan tanggal perkiraan. Admin jurusan sudah bisa memasukkan calon wisudawan. Setelah tanggal yudisium ditetapkan, isi di Data Master dan hapus centang *Tanggal lulus masih perkiraan*.
4. **Jadikan tahun aktif** setelah pekerjaan tahun berjalan selesai: dasbor, beranda, dan pilihan bawaan pindah ke tahun itu.

## Survei mitra luar negeri

Menu **Alumni → Survei Mitra**. Instansi mengisi `/survei-mitra` tanpa akun, dalam bahasa Inggris (bawaan), Indonesia, atau Jepang (tautan langsung: `?bahasa=id|en|ja`). Formulir bawaan **ditutup**; tekan *Buka survei* setelah instrumen disahkan pengelola mutu.

- **Tahun survei** mengikuti tanggal jawaban dikirim dan berganti sendiri setiap 1 Januari. Halaman hasil membuka tahun berjalan; tahun sebelumnya ada di saringan *Tahun pengisian*. Tautan dan QR tidak berubah.
- Grafik: sebaran skor 1–5 tiap indikator, indeks menurut negara/kategori/institusi/prodi, dan perbandingan antartahun.
- Poster A4 dan PNG QR: tombol *Cetak / unduh QR*. Selama survei dibuka, menu **Survei Mitra** tampil di menu utama dan beranda.
- Indeks Kepuasan = jumlah skor valid butir 1–11 ÷ (5 × jawaban valid) × 100%. Butir 12 dilaporkan terpisah. Skala 1 (sangat tidak puas) sampai 5 (sangat puas), semua butir wajib diisi.
- Hak `survei.lihat`: lihat hasil (admin jurusan hanya prodi jurusannya). Hak `survei.kelola`: buka/tutup dan hapus jawaban.

## Skema dan integrasi

Aplikasi lain membaca data lewat API (`docs/API-INTEGRASI.md`). Super admin mendaftarkan aplikasi di **Pengaturan → Integrasi Aplikasi** lalu menyerahkan tokennya ke tim IT. Bila token bocor, tekan *Ganti token* atau *Matikan*.

Struktur basis data untuk pengembang aplikasi lain ada di `docs/skema/`: `panada-skema.sql` (DDL MySQL tanpa data), `panada.dbml` (diagram di dbdiagram.io), dan `integrasi-views.sql` (rancangan view baca-saja tanpa NIK, PIN, tanggal lahir, dan kontak; belum dipasang di produksi).
