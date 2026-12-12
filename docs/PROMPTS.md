# Prompt siap tempel untuk Claude Code

Jalankan satu prompt per sesi (atau `/milestone M1` dst. bila folder `.claude/commands` sudah disalin). Setelah tiap milestone: periksa hasil di browser HP & laptop, lalu commit.

---

## Prompt awal (sekali saja, di folder proyek kosong)

```
Baca CLAUDE.md, docs/SPEC.md, dan docs/PLAN.md. Ringkas dalam 10 baris apa yang
akan dibangun dan urutan milestone-nya, lalu sebutkan pertanyaan yang perlu saya
jawab sebelum mulai (misalnya kode prodi D3 Kebidanan yang belum ada di data).
Jangan menulis kode dulu.
```

## M0 — Fondasi

```
Kerjakan milestone M0 di docs/PLAN.md. Proyek ini sudah dibuat dengan Livewire
starter kit. Salin stubs/ sesuai README, pasang paket di CLAUDE.md, pakai tema
stubs/resources/css/app.css, dan buat layout publik (header, menu HP, footer)
yang meniru design/prototype/index.html. Cek di lebar 390 px dan 1280 px.
Akhiri dengan Pint, Pest, dan centang kriteria M0.
```

## M1 — Master, peran, impor

```
Kerjakan M1. Mulai dari migrasi & MasterSeeder di stubs/, tambahkan yang kurang
sesuai bagian "Skema database" di SPEC. Buat impor yudisium mengikuti
docs/DATA-FORMATS.md dan uji dengan tests/fixtures/yudisium_contoh.xlsx: setiap
anomali di berkas itu harus muncul di laporan impor dengan alasan yang benar.
Tulis tes otorisasi untuk admin_jurusan.
```

## M2 — Verifikasi draft lulusan

```
Kerjakan M2. Guard lulusan dengan NIM + tanggal lahir dan throttle. DraftQuota
dari stubs/ wajib memakai lockForUpdate; tulis tes bahwa dua permintaan
bersamaan hanya menambah satu hitungan. Render draft di server memakai posisi
docs/FORMAT-CETAK.md dengan watermark. Ikuti alur layar "Draft" di prototipe
(kartu 3 data + signature_pad, pernyataan, kontak, pas foto Cropper.js), lalu
lembar verifikasi PDF ber-QR.
```

## M3 — Verifikasi jurusan & riwayat

```
Kerjakan M3: halaman verifikasi admin jurusan (pindai QR / cari NIM),
setujui/kembalikan, penanda masalah yang menahan tahap, tabel riwayat_proses
yang terisi otomatis lewat satu metode Lulusan::pindahTahap(), dan /cek-status
publik yang hanya menampilkan tahap.
```

## M4 — PIN & cetak

```
Kerjakan M4. Pakai IjazahMerge dan PinIjazah dari stubs/. Template cetak Blade
per jenjang dengan posisi mm dari docs/FORMAT-CETAK.md (mode blanko: hanya isian).
Profil printer dengan offset X/Y dan halaman uji bergaris. Menu Status Ijazah
seperti prototipe (ubah tahap satuan & massal, alasan penolakan per baris).
Rute cetak hanya untuk super_admin dan admin_direktorat.
```

## M5 — Tanda terima & dasbor

```
Kerjakan M5. Tanda terima dua mode (lulusan / admin: saat wisuda atau loket)
persis aturan di CLAUDE.md nomor 7, PDF ber-QR ke email lewat queue. Dasbor
monitoring seperti prototipe, angka dari query yang dites.
```

## M6 — Perbaikan ijazah

```
Kerjakan M6. Lembar perbaikan dibuat dari templates/format_perbaikan_ijazah.docx
memakai PhpWord TemplateProcessor (ganti PIN, cloneRow untuk tabel), lalu PDF.
Bandingkan hasilnya dengan berkas asli: margin, ukuran tabel, logogram 5%.
Validasi PIN baru ≠ PIN lama; deteksi angka tanggal Excel.
```

## M7 — Tracer

```
Kerjakan M7. Ekspor tracer adalah tabel HTML berekstensi .xls; baca dengan
parser HTML. Pencocokan 3 langkah, antrean konfirmasi, pengingat WA/email lewat
queue. Rekap harus sama persis dengan tests/fixtures/rekap_harapan.json untuk
tests/fixtures/tracer_contoh.xls. Ekspor memakai tata letak
templates/rekap_tracer_format.xlsx dengan rumus tetap hidup.
```

## M8 — Buku alumni & sumpah

```
Kerjakan M8 seperti layar "Buku Alumni" di prototipe: rak per angkatan, buka
buku, halaman dibalik, pita prodi, cari. Cetak PDF A4 tegak 3 alumni per halaman
dengan sampul dan daftar isi. Lalu kerangka modul sumpah profesi.
```
