# Format cetak

Dasar: format ijazah yang sudah dipakai Poltekkes Kemenkes Manado (Publisher, Oktober 2026) dan Pedoman Penatausahaan Ijazah 2025. **Tata letak tidak diubah**; semua ukuran untuk kertas A4. Satuan mm dari tepi kiri/atas kertas.

## 1. Ijazah — A4 lanskap (297 × 210 mm)

Blanko sudah pracetak (krem #FAF0E6, logo Kemenkes Poltekkes 72×15 mm di atas tengah, nama perguruan tinggi, logogram invisible ink 92×100 mm, hologram 35 mm kiri bawah, bingkai 10 mm). Aplikasi **hanya mencetak isian dan garis kotak pas foto**, tinta hitam. Mode draft (layar/PDF draft): kertas putih tanpa bingkai, logo + isian + watermark.

Semua baris isi rata tengah pada **sumbu x = 169 mm** (blanko punya hiasan di sisi kiri). `y` = garis dasar (baseline) baris.

| Unsur | x | y | Huruf (Pedoman) | Isi |
| --- | --- | --- | --- | --- |
| Nomor Ijazah Nasional | rata kanan, 11 mm dari tepi kanan | 12 (10 mm dari tepi atas) | Segoe UI 10 pt | `Nomor Ijazah Nasional: {PIN}` |
| Nomor Pokok PT | 169 tengah | 47,5 | Segoe UI 10 pt | `Nomor Pokok Perguruan Tinggi : 405025` |
| Nomor Pokok Prodi | 169 tengah | 52 | Segoe UI 10 pt | `Nomor Pokok Program Studi : {kode}` |
| Pembuka | 169 tengah | 63 | Segoe UI 12 pt | `Memberikan Ijazah kepada :` |
| Nama lengkap | 169 tengah | 73 | Segoe UI Semibold 24 pt, satu baris | `{nama}` sesuai KTP |
| NIM | 169 tengah | 81 | Segoe UI 16 pt | `NIM : {nim}` |
| Lahir | 169 tengah | 93 | Segoe UI 12 pt | `Lahir di {tempat} tanggal {tgl}` |
| Kelulusan | 169 tengah | 99 | Segoe UI 12 pt | `telah menyelesaikan pendidikan dan dinyatakan lulus pada tanggal {tgl_lulus} pada` |
| Prodi | 169 tengah | 107 | Segoe UI Semibold 19 pt | `{nama resmi prodi}` |
| Penghubung | 169 tengah | 113,5 | Segoe UI 12 pt | `dan kepadanya diberikan gelar` |
| Gelar | 169 tengah | 125 | Segoe UI Semibold 18 pt | `{gelar (singkatan)}` |
| Penutup | 169 tengah | 135,5 | Segoe UI 12 pt | `beserta segala hak, wewenang dan kewajiban yang melekat pada gelar tersebut.` |
| Jabatan kiri | 98 tengah | 161 | Segoe UI 12 pt | `Direktur` |
| Nama Direktur | 98 tengah | 192,5 | Segoe UI 12 pt tebal | |
| NIP Direktur | 98 tengah | 197,5 | Segoe UI 12 pt | `NIP. …` |
| Kotak foto | x 149,5–179,5 | y 153,5–193,5 | garis 0,25 mm | 30 × 40 mm, foto hitam putih ditempel |
| Kota & tanggal | 238 tengah | 156 | Segoe UI 12 pt | `Manado, {tanggal ijazah}` |
| Jabatan kanan | 238 tengah | 161 | Segoe UI 12 pt | `Ketua Jurusan {jurusan}` (atau Wakil Direktur Bidang Akademik) |
| Nama Ketua Jurusan | 238 tengah | 192,5 | Segoe UI 12 pt tebal | |
| NIP Ketua Jurusan | 238 tengah | 197,5 | Segoe UI 12 pt | |
| (Draft) Nama PT | 169 tengah | 41 | Playfair Display Bold 20 pt | hanya di draft |

Implementasi: Blade + CSS absolut dalam mm untuk mPDF (`@page { size: 297mm 210mm; margin: 0 }`), font Segoe UI & Playfair Display di-embed (`fontDir` mPDF). Profil printer menambah offset X/Y (mm) dan skala ke semua posisi. Tanggal lulus = tanggal yudisium (SK Direktur). Tanggal ijazah = tanggal wisuda atau tanggal ditandatangani pimpinan.

Referensi visual: `design/prototype/index.html` → layar Draft (fungsi `ijazahHTML`) memakai posisi di atas.

## 2. Lembar perbaikan ijazah — A4 lanskap

Sumber kebenaran: `templates/format_perbaikan_ijazah.docx`. Buat dengan PhpWord `TemplateProcessor`: ganti `405025484012025100057` dengan `${pin}`, ganti baris data tabel dengan `${tertulis}` / `${seharusnya}` lalu `cloneRow`. Konversi ke PDF (LibreOffice headless atau Gotenberg).

| Unsur | Ketentuan |
| --- | --- |
| Kertas / margin | A4 lanskap, margin 12,7 mm (720 twip) di keempat sisi |
| Nomor Ijazah Nasional | Paragraf rata kanan, 9 pt, spasi setelah 35 pt: `Nomor Ijazah Nasional : {PIN baru}` |
| Logogram | Gambar logogram Kemenkes (potongan kiri logo), 138,2 × 125,1 mm, transparansi 95% (alpha 5%), di belakang teks, x 85,7 mm, y ≈41 mm |
| Tabel | Rata tengah, y ≈69 mm, 2 kolom × 100 mm; baris tinggi min. 9,17 mm |
| Kepala | `Tertulis` · `Seharusnya`, tebal, latar #EDEDED, rata tengah, diulang tiap halaman |
| Garis | tunggal 1 pt, #777777 |
| Isi | Aptos 12 pt, rata tengah vertikal & horizontal |

Aturan pedoman: perbaikan memakai **PIN baru** dan mencantumkan keterangan kesalahan (Tertulis) serta hasil perbaikan (Seharusnya).

## 3. Buku alumni — A4 tegak (210 × 297 mm)

- Halaman 1 sampul (navy #0D3F6E, lencana PANADA, "Buku Alumni / Lulusan {tahun}", nama PT), halaman 2 daftar isi (prodi … nomor halaman), lalu halaman alumni.
- **3 alumni per halaman**, urut prodi (urutan tetap) lalu nama A–Z. Halaman prodi baru selalu mulai di halaman baru.
- Kepala halaman: nama prodi (Fraunces 4,6% lebar), jurusan; garis teal 1,3 mm. Kaki: "Buku Alumni Lulusan {tahun} · Poltekkes Kemenkes Manado" dan nomor halaman.
- Kartu alumni (tinggi sepertiga area isi): pas foto 3:4 (lebar ±48 mm), nama (Fraunces bold), NIM, Prodi, Lahir (tempat, tanggal — bisa disembunyikan), Yudisium, Wisuda.
- Margin: atas 15 mm, sisi 17 mm, bawah 21 mm. Latar #FBF6EA.
- Referensi visual: prototipe → Buku Alumni → Cetak buku (fungsi `pageHTML`).

## 4. Dokumen A4 tegak lainnya

- **Lembar verifikasi draft**: kepala (logo, judul, kode verifikasi + QR 30 mm), draft ijazah berwatermark diperkecil (lebar 180 mm), tabel 3 komponen (data, Sesuai/Tidak sesuai, koreksi, gambar tanda tangan), pernyataan, kontak, pas foto, tanggal kirim, kotak paraf admin jurusan.
- **Tanda terima ijazah**: identitas & PIN, tanggal dan jam diterima, cara penyerahan (loket / saat wisuda), penerima (sendiri / wakil + hubungan), dokumen diterima, pernyataan, TTD penerima & petugas, QR.
