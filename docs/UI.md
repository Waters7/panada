# Panduan tampilan

Prototipe yang bisa diklik: buka `design/prototype/index.html` di browser (berjalan tanpa server). Setiap layar punya alamat hash: `#beranda`, `#masuk`, `#draft` (setelah masuk), `#status-ijazah`, `#tanda-terima`, `#perbaikan`, `#dasbor`, `#buku`. Tangkapan layar ada di `design/screenshots/`.

Logika di prototipe (JavaScript, data di `localStorage`) hanya contoh perilaku. Di Laravel, aturan yang sama harus ada di server.

## Token warna (sudah di `stubs/resources/css/app.css`)

| Token | Terang | Gelap | Pakai untuk |
| --- | --- | --- | --- |
| `paper` | #FBF7EE | #0B1E30 | latar halaman |
| `cream` | #F5EEDC | #0F2840 | pita/hero, latar sekunder |
| `card` | #FFFFFF | #13304A | kartu |
| `ink` | #0D3F6E | #EAF1F7 | judul & teks utama |
| `body` | #2E4A63 | #C3D3E2 | paragraf |
| `muted` | #55687A | #9FB3C6 | teks kecil |
| `line` | #E6DFCC | #26496B | garis |
| `teal` | #08867A | sama | tombol utama (teks putih) |
| `teal-bright` | #0AA899 | sama | grafik, aksen |
| `navy` | #0D3F6E | sama | pita gelap, kartu angka utama |
| `lime` | #C5D82D | sama | sorotan, tombol di latar gelap (teks navy) |
| `warn-bg` / `warn-ink` / `warn-line` | #FDF4DA / #5C4508 / #E9B43A | #3A2E10 / #F2CF73 | masalah, peringatan |

Asal warna: logo Kemenkes (teal #08B7A2, lime #C5D82D), slogan "Bergerak, Inovatif, Berdampak" (navy #0D4A82), logo PANADA retro (krem #F5EEDC, navy #0D3F6E).

## Huruf

- Fraunces 600/700 — judul halaman & angka besar
- Plus Jakarta Sans 600–800 — tombol, label, judul kecil
- Inter 400–700 — isi
- Segoe UI + Playfair Display — hanya untuk dokumen ijazah (lihat FORMAT-CETAK)

## Komponen (kelas di app.css)

`.btn-primary`, `.btn-outline`, `.btn-lime`, `.btn-sm`, `.card`, `.field`, `.lbl`, `.h2`, `.pill`, `.opt` (radio/checkbox berbentuk kartu; tambah `.opt-bad` untuk pilihan "Tidak sesuai"), `.sig` (kanvas tanda tangan), `.subnav` (menu petugas berbentuk pil), `.err` (kotak galat).

## Aturan responsif

- Rancang dari 360 px. Satu kolom di HP; grid 2–5 kolom mulai `sm`/`lg`.
- Menu atas menjadi tombol hamburger di bawah `lg`; menu petugas berupa pil yang bisa digeser.
- Tabel lebar dibungkus `overflow-x-auto`, atau diubah menjadi kartu per baris (lihat Status Ijazah).
- Dokumen A4 (draft ijazah, lembar perbaikan) dipratinjau dengan lebar minimum 560 px di dalam kotak gulir horizontal.
- Target sentuh ≥ 44 px, input 16 px (mencegah zoom iOS), `:focus-visible` garis lime 3 px.
- Hormati `prefers-reduced-motion` (animasi buka buku & balik halaman dimatikan).

## Layar

| Layar | Peran | Isi utama |
| --- | --- | --- |
| Beranda | publik | hero + 3 tombol, cek status NIM, 3 langkah, pita tracer (557 / 383 / 69%), cuplikan buku, pengumuman |
| Masuk lulusan | publik | NIM + tanggal lahir, peringatan kunci |
| Draft | lulusan | gerbang kuota, draft A4 berwatermark, 3 kartu verifikasi + TTD, pernyataan, kontak, pas foto, hasil (kode + QR) |
| Dasbor | petugas | 10 kartu angka, lulusan per prodi, ijazah bermasalah, sebaran tahap, rekap |
| Status Ijazah | direktorat | filter, pilih massal, PIN & tahap per baris, cetak, tanda terima, riwayat |
| Tanda Terima | lulusan/admin | diisi oleh, cara penyerahan, tanggal & jam diterima, wakil, dokumen, TTD |
| Perbaikan Ijazah | direktorat | form + pratinjau lembar A4, daftar perbaikan & tahapnya |
| Buku Alumni | masuk | rak per angkatan → buku dibuka, balik halaman, pita prodi, cetak 3 alumni/halaman |
