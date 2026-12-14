# PANADA — Portal Alumni dan Data Akademik

Aplikasi web Poltekkes Kemenkes Manado untuk alur lulusan: verifikasi draft ijazah → cetak ijazah → tanda tangan → penyerahan, plus tracer study, buku alumni, sumpah profesi, dan perbaikan ijazah. Pengguna utama memakai HP, jadi setiap layar harus nyaman di lebar 360 px.

Spesifikasi lengkap: `docs/SPEC.md`. Rencana kerja bertahap: `docs/PLAN.md`. Format berkas impor: `docs/DATA-FORMATS.md`. Format cetak (posisi mm, huruf): `docs/FORMAT-CETAK.md`. Tampilan: `docs/UI.md` dan prototipe `design/prototype/index.html`.

## Stack (jangan ganti tanpa diminta)

- Laravel 13, PHP 8.3+, MySQL 8 / MariaDB 10.11
- Livewire 4 + Alpine (bawaan Livewire), Blade
- Tailwind CSS 4 lewat Vite (`@tailwindcss/vite`), tema di `resources/css/app.css` (sudah disiapkan di `stubs/`)
- Auth petugas: Laravel Fortify dari Livewire starter kit; 2FA opsional (keputusan pengguna 12 Des 2026, `PANADA_WAJIB_2FA=false`)
- Auth lulusan: guard terpisah `lulusan`, masuk dengan NIM + tanggal lahir (bukan email/password)
- Paket: spatie/laravel-permission, spatie/laravel-activitylog, maatwebsite/excel, mpdf/mpdf, phpoffice/phpword, simplesoftwareio/simple-qrcode
- Tes: Pest 4. Format kode: Pint.

## Perintah

- `composer dev` — server, queue, vite sekaligus
- `php artisan migrate:fresh --seed` — reset DB + data master
- `./vendor/bin/pest` — seluruh tes; `./vendor/bin/pest --filter=Pin` — satu kelompok
- `./vendor/bin/pint --dirty` — rapikan kode yang diubah
- `npm run build` — build aset produksi

## Bahasa dan penamaan

- Antarmuka, pesan validasi, notifikasi: **Bahasa Indonesia**. Tanggal ditampilkan `13 Januari 2004` (Carbon locale `id`).
- Nama tabel/kolom/model memakai istilah domain Indonesia seperti di `docs/SPEC.md` (`lulusan`, `gelombang_yudisium`, `tanda_terima_ijazah`). Jangan diterjemahkan ke Inggris.
- Kode (variabel, metode) boleh Inggris atau Indonesia, tapi konsisten per file.

## Aturan domain yang TIDAK boleh dilanggar

1. **Kuota draft 2 kali.** Satu tampilan = tombol "Buka Draft" ditekan. Segarkan halaman ≤10 menit dengan token yang sama tidak dihitung. Kunci baris (`lockForUpdate`) saat menambah hitungan. Tambah kuota hanya oleh petugas berhak akses `kuota.tambah` (bawaan: super admin, admin direktorat, admin jurusan untuk jurusannya; keputusan pengguna 14 Des 2026), wajib alasan, tercatat.
2. **Draft selalu berwatermark** `DRAFT – BUKAN IJAZAH SAH – {NIM} – {dd/mm/yyyy HH:mm}`, dirender di server (gambar/PDF), bukan lapisan CSS.
3. **PIN ijazah**: kosong atau tepat 21 digit, diawali `405025` + kode prodi 5 digit, digit ke-12..15 = tahun lulus. Unik. Teks seperti "Belum ada PIN" dianggap kosong. Validasi di `App\Rules\PinIjazah`.
4. **Siap cetak** hanya bila: disetujui jurusan, PIN valid, NIK 16 digit, data master prodi lengkap, tanggal lulus & tanggal ijazah ada, penandatangan aktif pada tanggal ijazah ada, dan tidak ada masalah terbuka. Pakai scope `Lulusan::siapCetak()`.
5. **Tahap ijazah** (enum `TahapIjazah`, urut): Diimpor → DraftDibuka → DikirimLulusan → DisetujuiJurusan → SiapCetak → Tercetak → ProsesTtdKajur → ProsesTtdDirektur → SiapDiambil → Diterima. `Diterima` hanya lewat tanda terima. Setiap perubahan tahap menulis `riwayat_proses`.
6. **Hak akses**: diperiksa lewat hak akses (permission spatie, katalog `App\Support\HakAkses`), bukan nama peran. Super admin mengatur peran & hak di menu Hak Akses; super admin selalu boleh semua (`Gate::before`). Pemetaan bawaan: cetak & ubah tahap setelah Tercetak hanya `super_admin` dan `admin_direktorat`; `admin_jurusan` hanya jurusannya sendiri (tanpa hak `jurusan.semua` → scope `jurusan_id`); `admin_tracer` hanya modul tracer. Rute/menu baru wajib memakai `permission:<hak>` dan hak baru ditambahkan ke katalog + migrasi `HakAkses::pasang()`.
7. **Tanda terima**: diisi lulusan (+ TTD petugas) atau diisi admin untuk penyerahan saat wisuda (wajib unggah daftar terima wisuda; TTD lulusan tidak wajib). Tanggal & jam diterima wajib.
8. **Perbaikan ijazah**: wajib PIN baru (≠ PIN lama), minimal satu baris Tertulis/Seharusnya, format lembar persis `templates/format_perbaikan_ijazah.docx` (A4 lanskap).
9. **Format cetak ijazah** mengikuti `docs/FORMAT-CETAK.md` (A4 lanskap, posisi mm, Segoe UI/Playfair Display sesuai Pedoman Penatausahaan Ijazah 2025). Jangan mengubah tata letak yang sudah dipakai.
10. **Impor** tidak boleh menyimpan baris bermasalah diam-diam: tolak atau tandai sesuai `docs/DATA-FORMATS.md`, lalu tampilkan laporan impor.

## Data pribadi

- NIK, PIN, tanggal lahir disimpan dengan cast `encrypted`; pencarian lewat kolom hash (`nik_hash`, `pin_hash`).
- Berkas asli dari kampus (SK, Excel ijazah, ekspor tracer) **jangan pernah di-commit**. Taruh di `storage/app/private/import/` (sudah di `.gitignore`). Tes memakai `tests/fixtures/` yang berisi nama fiktif.
- Buku alumni hanya untuk pengguna yang sudah masuk. Tanggal lahir di buku bisa disembunyikan lulusan.

## Tampilan

- Warna & komponen dari `resources/css/app.css` (token `teal`, `navy`, `lime`, `cream`, `paper`, kelas `.btn-primary`, `.card`, `.field`, dll.). Jangan menulis warna hex baru di Blade.
- Tiru struktur & perilaku layar dari `design/prototype/index.html` (sudah responsif). Logo di `design/logo/`.
- Target sentuh ≥ 44 px, input 16 px, fokus terlihat, label pada setiap input.

## Cara bekerja

- Kerjakan per milestone di `docs/PLAN.md`. Sebelum menulis kode, baca bagian SPEC yang relevan. Setelah selesai: tulis/jalankan tes Pest, jalankan Pint, lalu centang kriteria penerimaan milestone itu di PLAN.md.
- Jangan menambah paket di luar daftar stack tanpa menjelaskan alasannya dulu.
- Bila spesifikasi tidak jelas atau bertentangan dengan data contoh, tanyakan; jangan menebak aturan akademik.
