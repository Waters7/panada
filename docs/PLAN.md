# Rencana pembangunan PANADA

Kerjakan berurutan. Setiap milestone selesai bila semua kriteria penerimaan tercentang dan `./vendor/bin/pest` hijau. Prompt siap tempel untuk tiap milestone ada di `docs/PROMPTS.md`.

Prioritas: M1–M3 dulu, karena SK Yudisium Tahap II (7 Desember 2026) sudah terbit dan lulusan perlu memverifikasi draft.

---

## M0 — Fondasi proyek

- Proyek dibuat dari Livewire starter kit (Laravel 13, Livewire 4, Fortify, Pest).
- Salin isi `stubs/` ke proyek (lihat README). Pasang paket stack di `CLAUDE.md`.
- Tema Tailwind 4 dari `stubs/resources/css/app.css`; font Fraunces, Plus Jakarta Sans, Inter, Playfair Display.
- Layout dasar: header (logo Kemenkes Poltekkes + PANADA), menu HP, footer (slogan + BLU Speed), sesuai prototipe.

Kriteria penerimaan
- [ ] `composer dev` jalan; halaman beranda tampil sama dengan prototipe di 390 px dan 1280 px
- [ ] Mode gelap memakai token yang sama (tidak ada teks gelap di latar gelap)
- [x] `.gitignore` memuat `storage/app/private/import/`
- [x] Pint dan Pest jalan di CI lokal

## M1 — Data master, peran, impor yudisium

- Migrasi inti (stubs) + `MasterSeeder` (PT 405025, jurusan, prodi beserta kode, gelar, penandatangan dengan masa jabatan).
- Peran spatie: `super_admin`, `admin_direktorat`, `admin_jurusan` (punya `jurusan_id`), `admin_tracer`, `pimpinan`. Lulusan memakai guard sendiri.
- CRUD data master (Livewire) untuk super admin/direktorat.
- Impor gelombang: (a) Excel ijazah per prodi format Gelombang 1, (b) lampiran SK yudisium (template Excel PANADA). Validasi sesuai `docs/DATA-FORMATS.md`; laporan impor dengan unduh baris bermasalah.
- Log aktivitas (spatie/activitylog) untuk semua perubahan data lulusan.

Kriteria penerimaan
- [x] Impor `tests/fixtures/yudisium_contoh.xlsx` menghasilkan baris valid tersimpan dan baris bermasalah terdaftar dengan alasan (NIM 13 digit, tahun lahir tidak wajar, kolom NIK bergeser, PIN berupa teks)
- [x] JK & agama dinormalisasi; IPK "3,95" tersimpan 3.95; "Manado25 April 2005" terpisah benar
- [x] Admin jurusan hanya melihat lulusan jurusannya (tes otorisasi)
- [x] NIK/PIN/tanggal lahir terenkripsi di DB, bisa dicari lewat hash

## M2 — Verifikasi draft ijazah oleh lulusan

- Login lulusan (NIM + tanggal lahir, throttle 5/15 menit per NIM & IP).
- Layar peringatan kuota, buka draft (layanan `DraftQuota`), draft dirender server berwatermark mengikuti `docs/FORMAT-CETAK.md`.
- Tiga kartu (nama, NIM, TTL): Sesuai/Tidak sesuai, koreksi + bukti wajib bila tidak sesuai, tanda tangan (signature_pad) per kartu.
- Pernyataan wajib, email & WhatsApp (normalisasi 62…, saran salah ketik domain), pas foto 3:4 (Cropper.js, min 600×800, ≤2 MB).
- Lembar verifikasi PDF (mPDF) ber-QR + kode verifikasi.

Kriteria penerimaan
- [ ] Tampilan ke-3 ditolak; segarkan ≤10 menit tidak menambah hitungan; dua permintaan bersamaan hanya menambah 1 (tes konkurensi)
- [x] Watermark memuat NIM dan waktu; teks draft tidak bisa diseleksi
- [ ] Pengiriman ditolak bila salah satu TTD/pernyataan/kontak/foto kurang, dengan pesan per kolom
- [ ] PDF lembar verifikasi terunduh dan QR membuka halaman verifikasi petugas

## M3 — Verifikasi jurusan, masalah, riwayat

- Pindai QR / cari NIM → setujui atau kembalikan (catatan wajib; kembalikan = +1 kuota + notifikasi).
- Penanda masalah (kategori, catatan, penanggung jawab, target) yang menahan tahap.
- `riwayat_proses` + linimasa di profil lulusan (petugas lengkap, lulusan ringkas).
- Pelacak status publik `/cek-status` (hanya tahap, tanpa data pribadi).

Kriteria penerimaan
- [ ] Setiap perubahan tahap & data tercatat dengan pelaku dan waktu
- [x] Lulusan bermasalah tidak bisa naik ke Siap cetak
- [x] Cek status publik tidak membocorkan nama/TTL

## M4 — PIN, cetak ijazah, tahap tanda tangan

- Isian PIN (satuan & impor), aturan `PinIjazah`.
- Makro gabung-data `IjazahMerge` + template Blade per jenjang (posisi mm) → PDF A4 lanskap; profil printer (offset X/Y, skala) + halaman uji.
- Cetak satuan & per prodi (hanya yang `siapCetak`), log cetak & cetak ulang beralasan.
- Status Ijazah: ubah tahap satuan & massal (Proses TTD Ketua Jurusan → Proses TTD Direktur → Siap diambil) dengan alasan penolakan per baris.
- Tampilan baca-saja status cetak untuk admin jurusan.

Kriteria penerimaan
- [ ] Halaman uji di kertas biasa, ditumpuk di atas blanko, tepat dengan posisi di `docs/FORMAT-CETAK.md` (selisih ≤1 mm)
- [ ] Cetak per prodi melewati yang belum lengkap dan menyebut alasannya
- [x] Admin jurusan tidak bisa memanggil rute cetak (403)

## M5 — Tanda terima & dasbor monitoring

- Tanda terima: mode lulusan dan mode admin (saat wisuda / loket), diwakilkan + surat kuasa, dokumen diterima, TTD, PDF ber-QR ke email.
- Dasbor: kartu angka, sebaran tahap, lulusan per prodi, daftar bermasalah, rekap per prodi, filter tahun/gelombang/jurusan, ekspor Excel.

Kriteria penerimaan
- [x] Tanda terima hanya untuk tahap Siap diambil; menyimpan memindahkan ke Diterima dengan tanggal yang diisi
- [x] Mode wisuda menolak simpan tanpa unggahan daftar terima
- [x] Angka dasbor sama dengan hitungan langsung dari DB (tes)

## M6 — Perbaikan ijazah

- Menu admin direktorat: pilih lulusan, PIN baru, baris Tertulis/Seharusnya (deteksi angka tanggal Excel), dasar permohonan.
- Lembar perbaikan dari `templates/format_perbaikan_ijazah.docx` via PhpWord TemplateProcessor (ganti PIN, kloning baris tabel) → PDF.
- Tahap perbaikan: Diajukan → Dicetak → Proses TTD Kajur → Proses TTD Direktur → Siap diambil → Diserahkan.

Kriteria penerimaan
- [x] PIN baru sama dengan PIN lama ditolak
- [x] Lembar hasil identik tata letaknya dengan berkas format (A4 lanskap, margin 12,7 mm, tabel 2×100 mm) — DOCX dari template asli (dites); PDF identik butuh LibreOffice (`PANADA_SOFFICE`), tanpa itu PDF mPDF meniru tata letaknya
- [x] "38669" disarankan menjadi "13 November 2005"

## M7 — Tracer study

- Impor ekspor tracer (.xls yang sebenarnya HTML, 50 kolom), simpan semua kolom di JSON.
- Pencocokan: NIM persis → NIM dibersihkan → nama+prodi+tahun (antrean konfirmasi).
- Daftar belum mengisi + kontak terbaru, pengingat WA (wa.me & gateway) dan email massal (queue).
- Rekap sesuai `templates/rekap_tracer_format.xlsx` (aturan hitung di SPEC), ekspor dengan rumus hidup + sheet daftar belum mengisi.

Kriteria penerimaan
- [x] Impor `tests/fixtures/tracer_contoh.xls` menghasilkan rekap yang sama dengan `tests/fixtures/rekap_harapan.json`
- [x] Masa tunggu negatif dikecualikan dan dihitung di catatan

## M8 — Buku alumni & sumpah profesi

- Rak per angkatan, buka buku (animasi sampul), 2 halaman di laptop / 1 di HP, pita penanda prodi, cari nama/NIM.
- Cetak buku A4 tegak, 3 alumni per halaman, sampul + daftar isi (mPDF).
- Kerangka sumpah profesi (acara, peserta per agama, template dokumen).

Kriteria penerimaan
- [x] Buku hanya bisa dibuka pengguna yang masuk
- [x] PDF buku: 3 alumni per halaman, urut prodi lalu nama A–Z

## M9 — Produksi

- Notifikasi WA gateway (env), antrean, cadangan DB harian, PWA (manifest + ikon `design/logo/panada-retro-ikon.png`).
- Uji beban login saat pengumuman, audit hak akses, dokumentasi admin.

Hasil:
- [x] Notifikasi email + WA gateway lewat antrean (`KirimNotifikasi`, `WaGateway`): verifikasi dikembalikan, ijazah tertahan, siap diambil.
- [x] Cadangan harian `panada:cadangan --berkas` 01.30, retensi 14 hari; pemulihan diuji (jumlah baris cocok).
- [x] PWA: `manifest.webmanifest`, ikon 192/512/maskable, `sw.js` (aset statis saja), `offline.html`.
- [x] Uji beban `panada:uji-beban`; batas login per NIM/IP dipisah agar NAT kampus tidak terkunci.
- [x] Audit hak akses `AuditAksesTest` (matriks peran × menu + semua rute admin wajib auth/2FA/peran).
- [x] Akun petugas masuk dengan NIP, sandi awal = NIP wajib diganti, peran ganda; `PetugasSeeder`.
- [x] Header keamanan, trusted proxies, `docs/PANDUAN-ADMIN.md`.
