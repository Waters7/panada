# Rancangan Aplikasi PANADA – Portal Alumni & Data Akademik

Dec 11, 2026 · @elricth

## Ringkasan dan nama aplikasi

PANADA adalah aplikasi web Laravel (mobile-first, Tailwind CSS) yang menyatukan alur lulusan Poltekkes Kemenkes Manado dari yudisium sampai menjadi alumni: verifikasi draft ijazah, cetak ijazah, tracer study, sumpah profesi, dan buku alumni. Satu data lulusan dipakai oleh semua modul, sehingga tidak ada lagi file Excel per jurusan yang disalin-tempel ke Publisher.

**Nama aplikasi: PANADA — Portal Alumni dan Data Akademik.** Panada adalah kue goreng khas Manado berisi cakalang. Tagline: *"Luar renyah, dalamnya lengkap."* Sama seperti panada, tampilannya sederhana tetapi isinya data lulusan yang lengkap.

Nama menu di dalam aplikasi tetap memakai istilah baku (Draft Ijazah, Cetak Ijazah, Tracer Study, Sumpah Profesi, Buku Alumni) agar tidak membingungkan pengguna. Unsur plesetan cukup di nama aplikasi, logo, dan sapaan di beranda.

## Teknologi, identitas visual, dan tampilan awal

### Tumpukan teknologi

| Lapisan | Pilihan | Alasan |
| --- | --- | --- |
| Backend | Laravel 13, PHP 8.3+ | Sesuai permintaan; ekosistem paket lengkap |
| Frontend | Blade + Livewire 4 + Alpine.js, Tailwind CSS v4 | Satu bahasa (PHP), interaktif tanpa SPA terpisah, ringan di HP |
| Database | MySQL 8 / MariaDB 10.11 | Umum di server kampus |
| Hak akses | spatie/laravel-permission | Role dan permission per jurusan |
| Jejak audit | spatie/laravel-activitylog | Siapa mengubah apa dan kapan |
| Excel | maatwebsite/excel (PhpSpreadsheet) | Import data ijazah, import tracer (.xls HTML), ekspor rekap sesuai format |
| PDF | mPDF | Mendukung watermark teks, ukuran A4 landscape, posisi mm presisi |
| Tanda tangan | signature\_pad (JS) | Tanda tangan di layar sentuh HP |
| Foto | Cropper.js + intervention/image | Potong 3x4, kompres otomatis |
| QR | simplesoftwareio/simple-qrcode | Kode verifikasi di lembar cetak |
| Buku alumni | StPageFlip (page-flip) | Efek buku yang bisa dibalik di HP dan laptop |
| Notifikasi | Queue + gateway WA (mis. Fonnte/Wablas) + SMTP | Pengingat tracer dan status verifikasi |
| Aplikasi HP | PWA (manifest + service worker) | Bisa "Tambahkan ke layar utama" tanpa Play Store |

### Palet warna (diambil dari logo yang dilampirkan)

| Token Tailwind | Hex | Sumber | Dipakai untuk |
| --- | --- | --- | --- |
| `kemenkes-teal` | #08B7A2 | Daun logo Kemenkes | Warna utama, tombol primer, header |
| `kemenkes-lime` | #C5D82D | Daun hijau muda logo | Aksen, badge "baru", sorotan |
| `kemenkes-cyan` | #00BACB | Tulisan "Kemenkes" | Tautan, ikon |
| `poltekkes-green` | #46B980 | Tulisan "Poltekkes Manado" | Status sukses |
| `bbb-navy` | #0D4A82 | Slogan "Bergerak" | Teks judul, footer gelap |
| `bbb-green` | #3A8A1C | Slogan "Inovatif" | Grafik |
| `bbb-yellow` | #F2C12E | Garis kuning slogan | Peringatan, sisa kesempatan lihat draft |
| `blu-blue` | #068DAB | Logo BLU Speed | Footer layanan BLU |

Logo PANADA bergaya retro: siluet panada bertepi kerut dengan toga sebagai ruang negatif, latar krem #F5EEDC dan navy #0D3F6E. Tipografi: Fraunces (serif retro) untuk logo dan judul besar, Plus Jakarta Sans untuk menu dan judul kecil, Inter untuk isi; semuanya gratis di Google Fonts. Sudut kartu membulat 16 px, mengikuti bentuk daun logo Kemenkes.

### Apa yang bagus di tampilan awal (beranda publik)

1. **Header** dengan logo Kemenkes Poltekkes Manado di kiri dan logo BLU Speed kecil di kanan; tombol "Masuk Lulusan" dan "Masuk Petugas" dipisah agar lulusan tidak salah pintu.
2. **Hero** berlatar gradasi teal ke cyan dengan motif daun transparan, sapaan "Selamat, Lulusan 2026!", dan tiga tombol besar yang ramah jempol: Cek Draft Ijazah, Isi Tracer Study, Lihat Buku Alumni.
3. **Hitung mundur** ke tanggal wisuda atau batas verifikasi gelombang berjalan.
4. **Pelacak status ijazah tanpa login**: ketik NIM, tampil tahap saja (Menunggu verifikasi / Diverifikasi jurusan / Siap cetak / Tercetak / Siap diambil), tanpa data pribadi.
5. **Angka capaian** per prodi dalam kartu: lulusan terverifikasi, pengisian tracer (%), alumni bekerja di fasyankes.
6. **Tiga langkah verifikasi** bergambar ikon (Masuk dengan NIM + tanggal lahir → Periksa dan tanda tangan → Cetak lembar, serahkan ke jurusan).
7. **Cuplikan buku alumni**: kartu foto berputar (hanya alumni yang setuju fotonya publik).
8. **Pengumuman** jadwal yudisium, pengambilan ijazah, dan sumpah profesi.
9. **Footer** navy dengan slogan "Bergerak, Inovatif, Berdampak — Menuju Keunggulan Asia Pasifik 2039", alamat, dan kontak WA akademik.

Mockup tampilan ada di artefak desain, dan prototipe website responsif yang bisa diklik ada di [PANADA – Portal Alumni dan Data Akademik](https://claude.ai/artifact/T2A1i2KaQF6kD57ymJkHq4) (Tailwind terkompilasi; sumber `app.src.css` dan `tailwind.config.js` ikut disertakan untuk dipindahkan ke `resources/css` Laravel).

## Peran dan hak akses

Enam peran. Admin jurusan hanya melihat data jurusannya sendiri (scope otomatis lewat `jurusan_id`), dan hanya super admin serta admin direktorat yang bisa mencetak ijazah.

| Fitur | Super Admin | Admin Direktorat (Akademik) | Admin Jurusan | Admin Tracer | Lulusan / Alumni | Pimpinan |
| --- | --- | --- | --- | --- | --- | --- |
| Data master (PT, jurusan, prodi, penandatangan) | Kelola | Kelola | Lihat | — | — | Lihat |
| Import data yudisium / gelombang | Ya | Ya | Jurusannya | — | — | — |
| Isi PIN ijazah | Ya | Ya | Jurusannya | — | — | — |
| Lihat & verifikasi draft (lulusan) | — | — | — | — | Miliknya, maks. 2 kali | — |
| Setujui / kembalikan verifikasi | Ya | Ya | Jurusannya | — | — | — |
| Tambah kuota lihat draft | Ya | Ya | Jurusannya | — | — | — |
| Cetak ijazah (satuan / per prodi) | Ya | Ya | Lihat status sudah/belum cetak | — | — | Lihat status |
| Tracer: import, pencocokan, pengingat | Ya | Lihat | Lihat jurusannya | Kelola | Lihat status sendiri, perbarui kontak | Lihat rekap |
| Rekap tracer (ekspor Excel) | Ya | Ya | Jurusannya | Ya | — | Ya |
| Sumpah profesi | Ya | Ya | Jurusannya | — | Lihat jadwal | — |
| Buku alumni | Kelola | Kelola | Lihat | Lihat | Lihat, atur izin foto | Lihat |
| Log aktivitas | Semua | Akademik | Jurusannya | Tracer | — | — |

Lulusan masuk dengan **NIM + tanggal lahir**. Petugas masuk dengan email + kata sandi dan wajib 2FA (kode di aplikasi autentikator) karena bisa mengubah PIN dan mencetak ijazah.

## Alur status lulusan

```
Diimpor → Draft dibuka (maks. 2×) → Dikirim lulusan (3 TTD + pernyataan) → [Disetujui jurusan?]
   tidak → dikembalikan, kuota tampil +1 → Draft dibuka
   ya    → Siap cetak (PIN + data lengkap) → Tercetak → Proses TTD Ketua Jurusan
           → Proses TTD Direktur → Siap diambil (loket / wisuda) → Diterima (tanda terima)
```

Setiap lulusan bergerak lewat sepuluh status. Draft yang dikembalikan jurusan mendapat satu tambahan kuota tampil; Siap cetak baru tercapai bila PIN dan data master lengkap. Di status mana pun, petugas bisa memasang tanda **Bermasalah** yang menahan proses sampai diselesaikan (lihat Modul 6).

## Modul 1 — Verifikasi draft ijazah oleh lulusan

Lulusan yang sudah tercantum di SK yudisium (contoh: SK Tahap II, 7 Desember 2026, 124 lulusan) membuka draft ijazahnya sendiri, memastikan nama, NIM, dan tempat-tanggal lahir sesuai KTP dan ijazah terakhir, lalu menandatangani pernyataan. Draft hanya bisa dibuka 2 kali dan selalu berwatermark.

### Data sumber per gelombang

- **Gelombang 1**: import file Excel ijazah per prodi yang sudah ada (kolom NO, PIN, No Pokok PS, NIM, NAMA MAHASISWA, TEMPAT LAHIR, TANGGAL LAHIR, Program Studi, Gelar, NIK, JENIS KELAMIN, AGAMA, IPK, PREDIKAT, KET). Kolom PIN boleh kosong.
- **Gelombang 2 dan seterusnya**: import lampiran SK yudisium (No, Nama, NIM, Tempat Tanggal Lahir, JK, Agama, IPK, Predikat) atau template Excel PANADA. Tempat dan tanggal lahir dipisah otomatis pada koma pertama ("Manado, 14 Maret 2004").
- Setiap gelombang menyimpan nomor SK, tanggal lulus (dicetak "dinyatakan lulus pada tanggal…"), tanggal ijazah ("Manado, 2 Oktober 2026"), dan tanggal wisuda.

### Langkah lulusan (di HP)

1. **Masuk** dengan NIM dan tanggal lahir (pemilih tanggal, bukan ketik bebas). Dibatasi 5 percobaan per 15 menit per NIM dan per IP. Sesi berakhir setelah 30 menit tanpa aktivitas.
2. **Layar peringatan sebelum membuka draft**: "Draft hanya dapat ditampilkan 2 kali. Ini tampilan ke-1 dari 2. Siapkan KTP dan ijazah terakhir Anda sebelum melanjutkan." Tombol "Buka Draft" baru aktif setelah dicentang "Saya sudah menyiapkan dokumen".
3. **Tampilan draft** berbentuk ijazah sesuai template jenjang (A4 landscape), dirender sebagai gambar di server sehingga teks tidak bisa disalin. Nomor Ijazah Nasional tertulis "(belum terbit)" jika PIN kosong.
4. **Verifikasi tiga komponen**, masing-masing satu kartu:
   - Nama lengkap — pilihan *Sesuai* / *Tidak sesuai*
   - NIM — pilihan *Sesuai* / *Tidak sesuai*
   - Tempat dan tanggal lahir — pilihan *Sesuai* / *Tidak sesuai*
   - Jika *Tidak sesuai*: isian data yang benar + unggah foto KTP atau ijazah terakhir sebagai bukti (wajib).
   - Setiap kartu punya kotak tanda tangan (paraf) dengan signature\_pad. Total 3 tanda tangan.
5. **Pernyataan** (wajib dicentang):

   > Saya menyatakan bahwa nama, NIM, serta tempat dan tanggal lahir pada draft ijazah ini telah saya periksa dan sesuai dengan KTP dan ijazah terakhir saya. Apabila di kemudian hari terdapat kesalahan, hal tersebut merupakan kelalaian saya pribadi dan saya siap menanggung segala konsekuensinya.
6. **Kontak aktif**: email (wajib, format valid, dicek ganda) dan nomor WhatsApp (format 08… atau +62, disimpan sebagai 628…). Opsional: kirim kode OTP ke WA untuk memastikan nomor aktif.
7. **Pas foto** untuk album alumni: unggah, potong otomatis rasio 3:4, minimal 600×800 px, maks. 2 MB, latar polos. Pratinjau langsung di kartu buku alumni.
8. **Kirim** → sistem membuat **Lembar Verifikasi Draft Ijazah** (PDF A4) berisi draft berwatermark, hasil tiga komponen + tiga tanda tangan, pernyataan, kontak, pas foto, kode verifikasi, dan QR. Lulusan mencetaknya dan menyerahkan ke admin jurusan.

### Aturan "hanya 2 kali tampil"

- Satu "tampilan" = satu kali tombol Buka Draft ditekan dan draft dirender. Menyegarkan halaman dalam 10 menit yang sama tidak dihitung lagi (token sesi tampilan), agar tidak habis karena sinyal putus. Formulir verifikasi tetap tersedia selama sesi yang sama memegang tampilan terakhir (tanpa batas 10 menit), sehingga gagal validasi atau memilih pas foto dari kamera tidak memaksa lulusan membuka draft lagi; hanya gambar draft yang dibatasi 10 menit.
- Setiap tampilan dicatat: nomor tampilan, waktu, IP, perangkat.
- Setelah 2 tampilan, tombol diganti pesan "Kesempatan melihat draft sudah habis. Hubungi admin jurusan." Lembar verifikasi yang sudah dikirim tetap bisa diunduh ulang (lembar itu bukan "tampilan draft").
- Tambah kuota (+1) oleh petugas yang punya hak akses "Tambah kuota tampil draft" (bawaan: super admin, admin direktorat, admin jurusan untuk jurusannya; keputusan pengguna 14 Des 2026), wajib alasan, tercatat di log dan tabel `reset_kuota`. Peran tanpa hak ini masih bisa mengajukan reset.
- Matriks di atas adalah pemetaan **bawaan**. Super admin dapat mengubah hak akses tiap peran dan membuat peran baru di menu Pengaturan → Hak Akses & Peran (`App\Support\HakAkses`).

### Watermark draft

- Teks diagonal berulang, merah transparan 15%: **DRAFT – BUKAN IJAZAH SAH – {NIM} – {tanggal jam}**.
- Watermark memuat NIM dan waktu, sehingga tangkapan layar yang beredar bisa dilacak.
- Di PDF memakai `SetWatermarkText` mPDF; di layar memakai gambar hasil render server (bukan lapisan CSS yang mudah dihapus lewat inspect element).

### Verifikasi oleh admin jurusan

- Admin memindai QR di lembar cetak (kamera HP) → langsung terbuka data lulusan.
- Admin membandingkan dengan lembar fisik dan KTP, lalu memilih **Setujui** atau **Kembalikan untuk perbaikan** (catatan wajib). Jika dikembalikan, lulusan mendapat WA/email dan satu kesempatan tampilan tambahan otomatis.
- Koreksi data (nama/TTL) dilakukan admin di data master lulusan; nilai lama disimpan di log.
- Daftar kerja admin jurusan: Belum membuka draft / Sudah kirim, menunggu verifikasi / Disetujui / Dikembalikan, dengan filter prodi dan tombol kirim pengingat WA.

## Modul 2 — Cetak ijazah

Ijazah hanya bisa dicetak bila datanya lengkap dan sudah diverifikasi jurusan; tombol cetak hanya ada untuk super admin dan admin direktorat (bagian akademik). Admin jurusan melihat status "Belum cetak / Tercetak (tanggal, oleh siapa)" tanpa tombol cetak.

### Fungsi makro (pengganti mail merge Publisher)

Saat ini ijazah dibuat dari file Publisher (.pub) per prodi + Excel. PANADA menggantinya dengan satu **makro gabung-data**: template ijazah per jenjang berisi penanda (placeholder) yang diisi otomatis dari data master dan data lulusan.

| Penanda | Diambil dari | Contoh |
| --- | --- | --- |
| `{PIN}` | lulusan.pin | 405025143012026100007 |
| `{KODE_PT}` | master perguruan tinggi | 405025 |
| `{KODE_PRODI}` | master prodi | 14301 |
| `{NAMA}` | lulusan.nama (sesuai hasil verifikasi) | Rivaldo Christian Mandagi |
| `{NIM}` | lulusan.nim | 711430122099 |
| `{TEMPAT_LAHIR}`, `{TGL_LAHIR}` | lulusan, tanggal format Indonesia | Kawangkoan, 13 Januari 2004 |
| `{TGL_LULUS}` | gelombang yudisium | 15 September 2026 |
| `{PRODI_RESMI}` | master prodi | Program Studi Keperawatan Program Sarjana Terapan |
| `{GELAR}` | master prodi | Sarjana Terapan Keperawatan (S.Tr.Kep.) |
| `{KOTA}`, `{TGL_IJAZAH}` | master PT + gelombang | Manado, 2 Oktober 2026 |
| `{JABATAN_KANAN}` | master jurusan | Ketua Jurusan Keperawatan |
| `{NAMA_DIREKTUR}`, `{NIP_DIREKTUR}` | penandatangan aktif pada tanggal ijazah | Dr. Hanung Prasetya, S.Kp., M.Si. |
| `{NAMA_KAJUR}`, `{NIP_KAJUR}` | penandatangan jurusan aktif pada tanggal ijazah | Maykel Alfian Kiling, … |

Penandatangan disimpan dengan masa jabatan (mulai–selesai), sehingga ijazah gelombang lama tetap memakai pejabat yang benar walau pejabat sudah berganti. Template mencetak hanya teks variabel di posisi milimeter di atas blanko ijazah yang sudah tercetak.

### Syarat "siap cetak" (semua harus terpenuhi)

- [ ] Status verifikasi = Disetujui jurusan
- [ ] PIN terisi, 21 digit, diawali kode PT (405025) + kode prodi lulusan, dan digit ke-12 sampai 15 = tahun lulus
- [ ] PIN unik (tidak dipakai lulusan lain)
- [ ] Kode PT, kode prodi, nama resmi prodi, dan gelar terisi di data master
- [ ] Tanggal lulus dan tanggal ijazah gelombang terisi
- [ ] Penandatangan direktur dan ketua jurusan aktif pada tanggal ijazah tersedia
- [ ] NIK 16 digit (untuk pelaporan PDDikti)

Lulusan yang belum lengkap tetap tampil di daftar dengan tanda merah dan alasan per baris ("PIN kosong", "Belum diverifikasi jurusan"), sehingga admin tahu apa yang kurang.

### Cara cetak

1. **Satuan**: dari profil lulusan, tombol Cetak.
2. **Per prodi / per gelombang**: pilih gelombang + prodi → sistem menyaring yang siap cetak → pratinjau PDF berurutan (urut NIM atau sesuai daftar SK) → Cetak.
3. **Kalibrasi printer**: profil printer menyimpan geser X/Y (mm) dan skala. Ada "halaman uji" yang mencetak garis bantu di kertas biasa untuk ditumpuk ke blanko sebelum blanko asli dipakai.
4. Setiap cetak tercatat: batch, waktu, petugas, nomor blanko (opsional). **Cetak ulang** wajib alasan (rusak, salah posisi, salah data) dan butuh persetujuan super admin bila sudah 2 kali.
5. Setelah tercetak, status berubah menjadi **Tercetak**, lalu **Diserahkan** saat lulusan mengambil ijazah (tanda tangan serah terima di tablet).

### Tahap setelah ijazah tercetak

Admin direktorat (bagian akademik) mengatur tahap berikut satu per satu atau massal per prodi, dan setiap perubahan tercatat di riwayat proses:

1. **Proses tanda tangan Ketua Jurusan** — ijazah tercetak dikirim ke jurusan.
2. **Proses tanda tangan Direktur** — ijazah kembali ke direktorat untuk ditandatangani Direktur dan distempel di sisi kiri tanda tangan Direktur (stempel tidak dipakai bila tanda tangan elektronik tersertifikasi).
3. **Siap diambil** — lulusan diberi tahu lewat WhatsApp/email; ijazah diserahkan di loket atau saat wisuda.
4. **Diterima** — hanya tercapai lewat tanda terima (Modul 6), tidak bisa dipilih langsung.

Aturan penahan: tahap Siap cetak ke atas tidak bisa dipilih bila PIN belum valid atau lulusan ditandai bermasalah; ubah massal melewati lulusan tersebut dan menyebut alasannya.

### Format cetak ijazah (Pedoman Penatausahaan Ijazah 2025)

Tata letak tetap mengikuti format ijazah yang sudah dipakai, pada A4 lanskap dengan margin 10 mm. Blanko berwarna krem (#FAF0E6) dan sudah memuat logo, nama perguruan tinggi, logogram invisible ink, hologram, dan supergrafis; aplikasi hanya mencetak isian dengan tinta hitam.

| Isi | Huruf dan ukuran |
| --- | --- |
| Nomor Ijazah Nasional (kanan atas, 10 mm dari tepi) | Segoe UI regular 10 pt |
| Nama perguruan tinggi (bila tidak pracetak) | Playfair Display bold 20 pt |
| Nomor pokok perguruan tinggi dan program studi | Segoe UI regular 10 pt |
| Nama lengkap (satu baris, sesuai KTP) | Segoe UI semibold 24 pt |
| NIM | Segoe UI regular 16 pt |
| Tempat dan tanggal lahir, tanggal lulus | Segoe UI regular 12 pt |
| Program studi dan program pendidikan | Segoe UI semibold 19 pt |
| Gelar dan singkatannya | Segoe UI semibold 18 pt |
| Kota dan tanggal terbit, nama dan jabatan penandatangan | Segoe UI regular 12 pt |
| Pas foto hitam putih | 30 × 40 mm, di antara kedua tanda tangan |

Tanggal lulus diisi tanggal yudisium sesuai SK Direktur; tanggal terbit diisi tanggal wisuda atau tanggal ijazah ditandatangani. Penandatangan: Direktur dan Ketua Jurusan (atau Wakil Direktur Bidang Akademik bila prodi belum punya jurusan). Template disimpan di aplikasi sebagai posisi milimeter, sehingga pratinjau di layar dan hasil cetak sama.

### Tampilan untuk admin jurusan

Tabel per prodi: nama, NIM, PIN (terisi/kosong), status verifikasi, status cetak, tanggal cetak, status penyerahan. Tidak ada tombol cetak. Ada ringkasan "38 dari 45 tercetak" per prodi.

## Modul 3 — Tracer study

PANADA tidak menggantikan kuesioner tracer Kemenkes; PANADA mengimpor hasil ekspornya, mencocokkan dengan daftar lulusan, menampilkan siapa yang belum mengisi beserta email dan WA terbaru, lalu membuat rekap sesuai format "Rekap Tracer Lulusan 2026".

### Import dan pencocokan

- Admin tracer mengunggah file ekspor (contoh: `Tracer_Poltekkes__09-12-2026.xls`). File ini sebenarnya HTML berekstensi .xls (1.335 baris, 50 kolom), jadi pembaca import memakai parser HTML tabel, bukan pembaca Excel biasa.
- Kolom yang dipakai: NIM, Nama Lengkap, Tanggal Lulus, Asal Program Studi, Nomor HP (WA aktif), Email aktif, "Apakah Anda saat ini sedang bekerja?", Jenis tempat kerja, "Kapan Anda mendapatkan pekerjaan pertama setelah lulus?", Negara Tempat Bekerja, "Apakah Anda melanjutkan studi setelah lulus?". Semua kolom lain disimpan utuh sebagai JSON untuk analisis lanjutan.
- Urutan pencocokan: (1) NIM persis; (2) NIM setelah dibersihkan dari spasi/titik/".0"; (3) nama dinormalisasi + prodi + tahun lulus. Hasil cara 3 masuk antrean **"Perlu konfirmasi"** untuk dicek manual oleh admin tracer, tidak langsung dihitung.
- Setiap import menyimpan tanggal cakupan ("Cakupan per 9 Desember 2026") agar rekap bisa dibandingkan antarwaktu.

### Daftar belum mengisi dan pengingat

- Tabel per prodi: nama, NIM, email dan WA dari verifikasi draft (lebih baru) atau dari tracer, status tracer, terakhir diingatkan.
- Tombol **Kirim pengingat WA** (satu-satu membuka wa.me dengan pesan terisi, atau massal lewat gateway dengan jeda antar-pesan) dan **Kirim email massal** lewat antrean.
- Templat pesan bisa diubah, dengan tautan langsung ke kuesioner tracer.
- Lulusan yang kontaknya tidak valid (WA bukan angka, email salah ketik seperti "gamil.com") ditandai untuk diperbarui.

### Aturan hitung rekap (mengikuti catatan di file rekap)

| Kolom rekap | Aturan |
| --- | --- |
| JML LULUSAN | Jumlah lulusan di SK yudisium tahun itu (Tahap I + Tahap II, dst.) |
| MENGISI TRACER YA / TIDAK | YA = ada jawaban kuesioner untuk kelulusan tahun itu; akun tanpa jawaban dihitung belum mengisi |
| BEKERJA YA / TIDAK | Dari pertanyaan sedang bekerja; tanpa jawaban dikecualikan |
| BEKERJA DI FASYANKES YA / TIDAK | YA = jenis tempat kerja Pemerintah atau Swasta (fasyankes); TIDAK = tidak bekerja atau non-fasyankes |
| MASA TUNGGU (<3, 3–6, 7–12, >12 bulan) | Selisih tanggal lulus ke pekerjaan pertama, khusus pekerja fasyankes; tanggal kerja sebelum tanggal lulus dikecualikan dan dicatat |
| BEKERJA DI LUAR NEGERI | Jenis tempat kerja Luar Negeri atau negara tempat bekerja bukan Indonesia |
| MELANJUTKAN PENDIDIKAN | Jawaban Ya pada pertanyaan melanjutkan studi |

Baris rekap: Jurusan → Prodi (Keperawatan: Ners, D4, Promkes, D3; Kebidanan: D3, D4 RPL; Sanitasi: D4, D3, D4 RPL; Gizi: D4, D3, D4 RPL; Kesgi, Farmasi, TLM: D3 Reg). Baris bawah: Total, Rekap hasil, Jumlah per kelompok, Persentase. Pemetaan prodi rekap ke kode prodi diatur di data master, jadi prodi baru cukup ditambah di sana.

### Ekspor

Tombol **Unduh Rekap (.xlsx)** menghasilkan file dengan tata letak sama persis dengan format yang dilampirkan (judul gabung sel, header dua baris, rumus SUM dan persentase tetap hidup), ditambah sheet kedua berisi daftar nama yang belum mengisi beserta kontaknya.

### Untuk alumni

Alumni melihat status "Sudah / Belum mengisi tracer", tombol ke kuesioner, dan formulir perbarui email/WA. Dasbor admin tracer menampilkan grafik pengisian per prodi dan tren antar-import.

## Modul 4 — Sumpah profesi (kerangka, dikembangkan nanti)

Menu sudah disiapkan di tahap awal dengan struktur data dasar; isi format menyusul setelah format resmi diberikan.

- **Acara sumpah**: nama acara, tanggal, tempat, prodi peserta, pejabat pengambil sumpah, rohaniawan per agama.
- **Peserta**: diambil otomatis dari lulusan prodi yang wajib sumpah (mis. Profesi Ners), dikelompokkan per agama karena naskah sumpah dan rohaniawan berbeda.
- **Dokumen**: naskah sumpah per agama, berita acara, daftar hadir, dan sertifikat/piagam sumpah — memakai makro gabung-data yang sama dengan ijazah, jadi format baru cukup diunggah sebagai template.
- **Kehadiran**: pindai QR peserta di lokasi.

## Modul 5 — Buku alumni

Satu buku digital per angkatan lulusan (tahun lulus), dibuka seperti buku sungguhan dengan efek balik halaman, dengan bookmark per prodi.

- **Isi kartu**: pas foto, nama, NIM, prodi, tempat dan tanggal lahir, tanggal yudisium, tanggal wisuda.
- **Struktur**: sampul (logo + "Buku Alumni Lulusan 2026") → sambutan direktur → daftar isi → bab per jurusan → bagian per prodi → kartu lulusan, 6 kartu per halaman di laptop, 2 per layar di HP.
- **Bookmark** di sisi buku (laptop) atau menu bawah (HP): satu pita warna per prodi; klik langsung ke halaman prodi.
- **Urutan**: per prodi, lalu nama A–Z (bawaan); bisa diganti ke urutan NIM atau urutan SK.
- **Pencarian** nama/NIM melompat ke halaman yang tepat.
- **Unduh PDF** siap cetak (A4 atau B5) untuk dicetak sebagai buku kenangan.
- **Privasi**: buku hanya bisa dibuka setelah masuk (alumni dan petugas). Alumni bisa memilih menampilkan atau menyembunyikan tanggal lahir di buku. Foto tanpa persetujuan tidak dipakai di beranda publik.
- Lulusan yang belum unggah foto tampil dengan siluet dan inisial, serta muncul di daftar pengingat.

### Rak buku dan buka buku

- Halaman Buku Alumni dibuka sebagai **rak**: satu sampul buku per angkatan lulusan (2026, 2025, dst.). Angkatan yang datanya belum diimpor tampil redup.
- Memilih sampul memutar sampul terbuka seperti buku sungguhan, lalu menampilkan buku angkatan itu: sampul, daftar isi per prodi, lalu halaman alumni.
- Laptop menampilkan dua halaman berdampingan; HP satu halaman. Halaman dibalik dengan tombol, panah keyboard, atau geser jari. Pita penanda per prodi dan daftar isi melompat ke halaman prodi.

### Cetak buku alumni

- Tombol **Cetak buku** menghasilkan A4 tegak, **2 alumni per halaman**, urut per program studi lalu nama A–Z. Kartu memuat judul KTI; tanggal wisuda ditulis di kepala halaman.
- Setiap alumni: pas foto 3×4, nama, NIM, program studi, tempat dan tanggal lahir, tanggal yudisium, tanggal wisuda.
- Halaman berkepala nama prodi dan jurusan, berkaki judul buku dan nomor halaman; ada sampul dan daftar isi dengan nomor halaman.

## Modul 6 — Dasbor monitoring, ijazah bermasalah, riwayat proses, dan tanda terima

Modul ini membuat pembuatan ijazah bisa dipantau dari satu layar: berapa lulusan, sampai tahap mana per prodi, siapa yang tertahan dan kenapa, serta kapan ijazah benar-benar diterima.

### Dasbor monitoring ijazah

- **Filter**: tahun lulus, gelombang (Tahap I/II/…), jurusan, prodi. Admin jurusan otomatis terkunci ke jurusannya.
- **Kartu angka**: Total lulusan · Sudah verifikasi draft · Disetujui jurusan · PIN terisi · Tercetak · Sudah diterima · **Bermasalah** (merah, bisa diklik).
- **Corong tahapan**: jumlah lulusan di tiap status, sehingga terlihat di tahap mana paling banyak tertahan.
- **Tabel per prodi**: jumlah lulusan, lalu bilah progres untuk tiap tahap (verifikasi, PIN, cetak, diterima), jumlah bermasalah, dan rata-rata lama proses (hari dari tanggal yudisium sampai diterima). Klik baris → daftar mahasiswa prodi itu.
- **Grafik**: lulusan per prodi (batang), dan tren ijazah tercetak dan diterima per minggu (garis).
- **Daftar perhatian**: masalah terbuka terlama, lulusan yang belum membuka draft lewat batas verifikasi, ijazah tercetak tetapi belum diambil lebih dari 30 hari.
- **Ekspor** dasbor ke Excel/PDF untuk laporan pimpinan. Pimpinan punya akses lihat saja.

### Penanda ijazah bermasalah

- Petugas (jurusan, akademik, super admin) bisa menandai lulusan di tahap mana pun dengan tombol **Tandai bermasalah**.
- Isian: kategori (Data tidak sesuai KTP/ijazah lama, NIM/NIK bermasalah, PIN bermasalah, Salah cetak/blanko rusak, Menunggu dokumen, Administrasi belum selesai, Lainnya), catatan, penanggung jawab, target selesai.
- Selama masalah terbuka, lulusan tidak bisa naik status (tidak bisa dicetak atau diserahkan) dan barisnya tampil merah di semua daftar.
- Lulusan melihat pesan ringkas di akunnya ("Ijazah Anda tertahan: menunggu dokumen. Hubungi admin jurusan") dan menerima WA/email.
- Masalah ditutup dengan **Selesaikan** + catatan penyelesaian. Satu lulusan bisa punya beberapa masalah; semuanya tersimpan.

### Riwayat proses per mahasiswa

Setiap kejadian tercatat otomatis dengan waktu, pelaku, dan perubahan, lalu tampil sebagai linimasa di profil lulusan (petugas melihat lengkap; lulusan melihat versi ringkas di akunnya):

1. Diimpor dari SK (nomor SK, oleh siapa)
2. Pertama kali masuk
3. Draft ditampilkan ke-1 / ke-2 (waktu, perangkat)
4. Verifikasi dikirim, foto diunggah, kontak diperbarui
5. Disetujui / dikembalikan jurusan (catatan)
6. Data dikoreksi (nilai lama → nilai baru)
7. PIN diisi / diubah
8. Ditandai bermasalah / diselesaikan
9. Dicetak / dicetak ulang (alasan, nomor blanko)
10. Tanda terima diisi dan ijazah diterima

### Tanda terima ijazah (wajib diisi lulusan)

Ijazah baru berstatus **Diterima** setelah tanda terima lengkap. Lulusan mengisi bagiannya di HP sebelum datang (atau di tablet loket), lalu petugas mengonfirmasi saat penyerahan.

| Bagian | Isian | Diisi oleh |
| --- | --- | --- |
| Identitas | Nama, NIM, prodi, Nomor Ijazah Nasional (PIN), nomor blanko | Otomatis dari sistem |
| **Tanggal diterima** | Tanggal dan jam ijazah diterima; terisi otomatis saat petugas menekan Serahkan, petugas boleh mengoreksi dengan alasan bila serah terima dicatat menyusul | Sistem / petugas |
| Penerima | Diambil sendiri atau diwakilkan | Lulusan |
| Jika diwakilkan | Nama wakil, hubungan, no. HP, unggah surat kuasa bermeterai dan KTP wakil | Lulusan |
| Dokumen yang diterima | Centang: ijazah asli, transkrip nilai, dokumen lain yang ditetapkan akademik (daftar bisa diatur) | Lulusan, dicek petugas |
| Pemeriksaan | Centang "Nama, NIM, tempat dan tanggal lahir, prodi, dan gelar pada ijazah sudah saya periksa dan sesuai" | Lulusan / wakil |
| Tanda tangan | Tanda tangan penerima dan tanda tangan petugas yang menyerahkan (signature pad) | Keduanya |
| Bukti | Foto saat serah terima (opsional) | Petugas |

Setelah dikonfirmasi, sistem membuat PDF tanda terima ber-QR, mengirim salinannya ke email lulusan, dan mencatat "Diterima pada {tanggal}" di riwayat proses dan dasbor.

**Tanda terima diisi admin (diberikan saat wisuda).** Bila ijazah diserahkan saat wisuda, admin direktorat mengisi tanda terima atas nama lulusan: pilih NIM, cara penyerahan *Diberikan saat wisuda*, tanggal dan jam acara, unggah foto/scan daftar terima wisuda yang ditandatangani lulusan, lalu tanda tangan petugas. Kotak tanda tangan lulusan tidak wajib karena tanda tangannya ada di daftar wisuda. Tanda terima hanya bisa disimpan untuk ijazah berstatus Siap diambil.

### Tabel tambahan

| Tabel | Kolom penting |
| --- | --- |
| `masalah_ijazah` | lulusan\_id, kategori, catatan, penanggung\_jawab\_id, target\_selesai, status (terbuka/selesai), dibuka\_oleh, diselesaikan\_oleh, catatan\_selesai, timestamps |
| `riwayat_proses` | lulusan\_id, kejadian, status\_dari, status\_ke, oleh (user/lulusan), data (JSON nilai lama/baru), ip, terjadi\_at |
| `tanda_terima_ijazah` | lulusan\_id, cetak\_id, tanggal\_diterima, penerima (sendiri/wakil), nama\_wakil, hubungan\_wakil, hp\_wakil, surat\_kuasa\_path, ktp\_wakil\_path, dokumen\_diterima (JSON), pemeriksaan\_ok, ttd\_penerima, ttd\_petugas, petugas\_id, foto\_path, kode\_qr |

## Modul 7 — Perbaikan ijazah (menu admin direktorat)

Perbaikan ijazah diterbitkan atas permohonan pemilik karena kesalahan penulisan muatan ijazah. Menurut Pedoman Penatausahaan Ijazah 2025, ijazah perbaikan memakai **Nomor Ijazah Nasional baru** dan wajib mencantumkan keterangan kesalahan serta hasil perbaikannya.

### Alur

1. Admin memilih lulusan (NIM); data ijazah lama dan PIN lama tampil.
2. Isi PIN baru dari PISN (21 digit, diawali 405025 + kode prodi; ditolak bila sama dengan PIN lama).
3. Isi baris **Tertulis → Seharusnya** untuk setiap data yang salah (nama, NIM, tempat lahir, tanggal lahir, prodi, gelar, tanggal lulus, lainnya). Memilih jenis data mengisi kolom Tertulis dari ijazah lama.
4. Aplikasi mengenali tanggal yang tercetak sebagai angka Excel (contoh di berkas format: 38669 = 13 November 2005) dan menawarkan perbaikannya.
5. Simpan, lalu cetak **lembar perbaikan**. Perbaikan punya tahapnya sendiri: Diajukan → Dicetak → Proses TTD Ketua Jurusan → Proses TTD Direktur → Siap diambil → Diserahkan; semuanya tercatat di riwayat lulusan dan dihitung di dasbor.

### Format lembar perbaikan (tidak diubah, dari berkas format\_perbaikan\_ijazah.docx)

| Unsur | Ketentuan |
| --- | --- |
| Kertas | A4 lanskap, margin 12,7 mm di keempat sisi |
| Nomor Ijazah Nasional | Rata kanan di atas, 9 pt, "Nomor Ijazah Nasional : {PIN baru}" |
| Latar | Logogram Kemenkes 138 × 125 mm di tengah, transparansi 5% |
| Tabel | Di tengah, 2 kolom masing-masing 100 mm: Tertulis dan Seharusnya; tinggi baris minimal 9,2 mm |
| Kepala tabel | Tebal, latar #EDEDED, rata tengah |
| Garis | 1 pt, warna #777777 |
| Huruf isi | Aptos 12 pt, rata tengah |

Di Laravel, lembar ini dibuat dari template berkas .docx tersebut (PhpWord TemplateProcessor mengganti PIN dan mengulang baris tabel) lalu dikonversi ke PDF, sehingga formatnya identik dengan berkas pedoman. Tabel tambahan: `perbaikan_ijazah` (lulusan\_id, pin\_lama, pin\_baru, dasar, baris JSON tertulis/seharusnya, tahap, diajukan\_oleh, timestamps).

## Fitur tambahan yang membantu

| Fitur | Manfaat | Prioritas |
| --- | --- | --- |
| Dasbor progres per prodi | Satu layar: % sudah lihat draft, % terverifikasi, % PIN terisi, % tercetak, % isi tracer, % foto masuk | Tahap 1 |
| Cek silang data SIAKAD / PDDikti | Mengotomatiskan file "full check" yang sekarang dibuat manual (Terdaftar di SIAKAD, SK Yudisium diinput, nama dan nomor SK sesuai) | Tahap 1 |
| Validasi saat import | Menahan NIM salah panjang, tanggal lahir tidak masuk akal, JK/agama tidak baku sebelum masuk database (lihat bagian temuan data) | Tahap 1 |
| Pelacak status ijazah publik | Lulusan cukup ketik NIM untuk tahu tahapnya, mengurangi pertanyaan ke loket | Tahap 1 |
| Notifikasi WA dan email otomatis | Saat dikembalikan untuk perbaikan, saat ijazah siap diambil, pengingat tracer | Tahap 1 |
| QR verifikasi keaslian | Pihak luar (RS, instansi) memindai QR untuk cek bahwa lulusan tercatat, tanpa membuka data pribadi | Tahap 2 |
| Jadwal dan serah terima ijazah | Lulusan pilih slot pengambilan; serah terima ditandatangani di tablet; bisa diwakilkan dengan surat kuasa | Tahap 2 |
| Integrasi legalisir | Alumni mengajukan legalisir ijazah dari akun alumni; bila aplikasi Layanan Terpadu sudah jalan, data ijazah dipakai bersama | Tahap 2 |
| Ekspor PDDikti (PIN, NIK, tanggal) | Format siap unggah untuk pelaporan ijazah elektronik | Tahap 2 |
| Undangan wisuda + nomor kursi | QR undangan untuk lulusan dan pendamping | Tahap 3 |
| Lowongan dan agenda alumni | Menaikkan kunjungan alumni dan peluang data tracer terbaru | Tahap 3 |
| Pengguna lulusan (survei atasan) | Melengkapi tracer dengan penilaian dari tempat kerja | Tahap 3 |
| Log aktivitas dan cadangan harian | Audit siapa mengubah PIN/nama/mencetak; backup database otomatis | Tahap 1 |

## Skema database

Tabel inti berpusat di `lulusan`; semua modul menempel ke sana lewat `lulusan_id`.

| Tabel | Kolom penting | Catatan |
| --- | --- | --- |
| `perguruan_tinggi` | kode\_pt (405025), nama, kota | Satu baris; sumber `{KODE_PT}` |
| `jurusan` | nama, singkatan | Keperawatan, Kebidanan, Gizi, Kesehatan Lingkungan, Kesehatan Gigi, Farmasi, TLM, dst. |
| `prodi` | jurusan\_id, kode\_prodi (5 digit), nama\_resmi, jenjang (D3/STr/Profesi), kelas (Reguler/RPL), gelar, label\_rekap\_tracer, label\_tracer\_kuesioner (mis. "(D3) Keperawatan"), wajib\_sumpah | Sumber `{KODE_PRODI}`, `{PRODI_RESMI}`, `{GELAR}` |
| `penandatangan` | jabatan (direktur/kajur), jurusan\_id, nama\_gelar, nip, mulai, selesai | Pejabat sesuai tanggal ijazah |
| `gelombang_yudisium` | nama (Tahap I/II), tahun\_akademik, nomor\_sk, tanggal\_sk, tanggal\_lulus, tanggal\_ijazah, tanggal\_wisuda, batas\_verifikasi | Satu SK = satu gelombang |
| `lulusan` | gelombang\_id, prodi\_id, nim (unik), nama, tempat\_lahir, tanggal\_lahir, nik, jk, agama, ipk, predikat, pin (unik, boleh null), email, no\_wa, foto, tampilkan\_tgl\_lahir, status | Data utama |
| `draft_tampilan` | lulusan\_id, ke (1/2), token, ip, user\_agent, dibuka\_at | Penghitung kuota 2 kali |
| `reset_kuota` | lulusan\_id, diajukan\_oleh, disetujui\_oleh, alasan | Jejak reset |
| `verifikasi_lulusan` | lulusan\_id, nama\_ok, nim\_ok, ttl\_ok, koreksi (JSON), bukti\_path, ttd\_nama, ttd\_nim, ttd\_ttl, pernyataan\_at, kode\_verifikasi, ip | Tiga tanda tangan disimpan sebagai PNG |
| `verifikasi_jurusan` | lulusan\_id, admin\_id, keputusan, catatan, diputus\_at | Riwayat setuju/kembalikan |
| `profil_printer` | nama, offset\_x\_mm, offset\_y\_mm, skala | Kalibrasi blanko |
| `cetak_batch` / `cetak_ijazah` | batch: gelombang, prodi, petugas; detail: lulusan\_id, cetakan\_ke, nomor\_blanko, alasan\_ulang, dicetak\_at | Status cetak per lulusan |
| `serah_terima` | digantikan tabel tanda\_terima\_ijazah (Modul 6) | Pengambilan ijazah |
| `tracer_import` | file, cakupan\_per, jumlah\_baris, diunggah\_oleh | Satu baris per unggahan |
| `tracer_jawaban` | import\_id, lulusan\_id (null bila belum cocok), cara\_cocok (nim/nim\_bersih/nama), nim\_mentah, nama\_mentah, bekerja, jenis\_tempat\_kerja, tgl\_kerja\_pertama, negara\_kerja, lanjut\_studi, data (JSON) | Semua 50 kolom tetap tersimpan di `data` |
| `pengingat` | lulusan\_id, kanal (wa/email), templat, status, dikirim\_at | Riwayat pengingat |
| `sumpah_acara` / `sumpah_peserta` | acara: tanggal, tempat, pejabat; peserta: lulusan\_id, agama, hadir\_at | Kerangka modul 4 |
| `buku_alumni` | tahun\_lulus, judul, sambutan, terbit | Satu buku per angkatan |
| `users` | name, email, password, jurusan\_id (untuk admin jurusan), 2fa\_secret | + tabel roles/permissions spatie |
| `activity_log` | subject, causer, properties (lama/baru) | spatie/activitylog |

PIN, NIK, dan tanggal lahir disimpan terenkripsi (`encrypted` cast Laravel) dengan kolom hash terpisah (`nik_hash`, `pin_hash`) agar tetap bisa dicari dan dicek keunikannya.

## Temuan pada data contoh dan aturan validasi import

File Excel Gelombang 1 dan SK Yudisium Tahap II menunjukkan masalah yang akan terbawa ke ijazah bila tidak ditahan saat import. Validasi di bawah menandai baris bermasalah dan tidak menyimpannya sampai diperbaiki.

| Temuan di file contoh | Contoh | Aturan di PANADA |
| --- | --- | --- |
| Kolom bergeser: kolom NIK berisi "P"/"L", kolom JK berisi agama | File D3 Keperawatan, Profesi Ners, STr Keperawatan, STr Promkes | NIK wajib 16 digit angka; jika kolom NIK berisi L/P, import ditolak dengan pesan "kolom bergeser" |
| Penulisan jenis kelamin tidak seragam | Perempuan, P, PEREMPUAN, Wanita, Laki-laki, Laki-Laki, Pria, L | Disimpan baku sebagai L/P; dicetak "Laki-laki"/"Perempuan" |
| Penulisan agama tidak seragam | Kristen, Protestan, Kristen Protestan, islam, ISLAM | Dipetakan ke daftar baku (Islam, Kristen, Katolik, Hindu, Buddha, Konghucu) |
| IPK campur teks dan angka | "3,95" (teks), 3.8859649… (angka panjang) | Disimpan desimal 2 angka; koma diubah titik |
| Panjang NIM berbeda per kelas | Reguler 12 digit; RPL Kebidanan dan RPL Sanitasi 11 digit (mis. 71133512501) | Pola NIM disimpan per prodi/kelas, bukan dipatok 12 digit |
| NIM kemungkinan salah ketik di SK | 7711341123905 (13 digit, D3 Gizi, Tahap II) | Ditandai "periksa NIM" dan dicocokkan ke SIAKAD sebelum draft dibuka |
| Tahun lahir tidak masuk akal | Tanggal lahir 14 Maret 2024 untuk lulusan STr Gizi Tahap II | Umur saat lulus harus 17–60 tahun; di luar itu ditandai |
| Kolom PIN berisi teks | "Belum ada PIN" pada 2 baris STr Sanitasi Lingkungan, Gelombang 1 | PIN hanya boleh kosong atau 21 digit angka dengan prefiks kode PT + kode prodi; teks dianggap kosong |
| PIN kosong | 18 baris Gelombang 1 (mis. STr Gizi RPL) | Boleh untuk draft, menahan status "siap cetak" |
| Tempat dan tanggal lahir menempel | "Manado25 April 2005", "Kotamobagu,17 Mei 2004" | Pemisah cerdas: koma, atau batas huruf-angka; hasil ditampilkan untuk dikonfirmasi admin |
| Email lulusan salah ketik | Domain "gamil.com" di data tracer | Saran perbaikan domain saat lulusan mengisi email |

Setiap import menghasilkan laporan: jumlah baris masuk, ditolak, dan diberi tanda, dengan tombol unduh baris bermasalah untuk diperbaiki di Excel lalu diunggah ulang.

## Struktur Laravel, route, dan potongan kode inti

### Struktur folder

```
app/
  Enums/StatusLulusan.php            // Imported … Diserahkan
  Http/Controllers/Lulusan/          // Login NIM, Draft, Verifikasi, Foto
  Http/Controllers/Admin/            // Master, Gelombang, Verifikasi, Cetak, Tracer, Buku
  Livewire/                          // Tabel interaktif, signature pad, cropper
  Services/IjazahMerge.php           // makro gabung-data
  Services/DraftQuota.php            // kuota 2 kali tampil
  Services/TracerMatcher.php         // pencocokan tracer
  Imports/YudisiumImport.php, TracerHtmlImport.php
  Exports/RekapTracerExport.php      // format rekap 2026
  Rules/PinIjazah.php
  Providers/MacroServiceProvider.php
resources/views/ijazah/{d3,str,profesi}.blade.php   // template posisi mm
resources/views/pdf/lembar-verifikasi.blade.php
```

### Route utama

| Method | URL | Peran |
| --- | --- | --- |
| GET/POST | /masuk-lulusan | Publik, throttle 5/15 menit |
| GET | /lulusan/draft | Lulusan |
| POST | /lulusan/draft/buka | Lulusan (memakai kuota) |
| POST | /lulusan/verifikasi | Lulusan |
| GET | /lulusan/lembar-verifikasi.pdf | Lulusan |
| GET | /cek-status/{nim} | Publik (tahap saja) |
| GET | /admin/verifikasi?prodi= | Admin jurusan, direktorat, super admin |
| GET | /v/{kode} | Hasil pindai QR, petugas |
| GET/POST | /admin/cetak, /admin/cetak/prodi/{prodi} | Admin direktorat, super admin |
| GET | /admin/status-cetak | Admin jurusan (baca saja) |
| POST | /admin/tracer/import | Admin tracer |
| GET | /admin/tracer/rekap.xlsx | Admin tracer, direktorat, pimpinan |
| GET | /buku-alumni/{tahun} | Semua yang sudah masuk |

### Makro (MacroServiceProvider)

```php
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\{Str, Carbon};

// Tanggal Indonesia: 13 Januari 2004
Carbon::macro('indo', function () { return self::this()->locale('id')->translatedFormat('j F Y'); });

// Hanya lulusan yang lengkap untuk dicetak
Builder::macro('siapCetak', function () {
    return $this->where('status', StatusLulusan::DisetujuiJurusan)
        ->whereNotNull('pin')
        ->whereNotNull('nik')
        ->whereHas('prodi', fn ($q) => $q->whereNotNull('kode_prodi')->whereNotNull('gelar'))
        ->whereHas('gelombang', fn ($q) => $q->whereNotNull('tanggal_lulus')->whereNotNull('tanggal_ijazah'));
});

// Nama baku untuk ijazah: spasi ganda dibuang
Str::macro('namaIjazah', fn (string $n) => Str::of($n)->squish()->value());
```

### Makro gabung-data ijazah

```php
class IjazahMerge
{
    public function data(Lulusan $l): array
    {
        $pt = PerguruanTinggi::first();
        $g  = $l->gelombang; $p = $l->prodi;
        $dir  = Penandatangan::aktif('direktur', null, $g->tanggal_ijazah);
        $kaj  = Penandatangan::aktif('kajur', $p->jurusan_id, $g->tanggal_ijazah);

        return [
            'PIN' => $l->pin,               'KODE_PT' => $pt->kode_pt,
            'KODE_PRODI' => $p->kode_prodi, 'NAMA' => Str::namaIjazah($l->nama),
            'NIM' => $l->nim,               'TEMPAT_LAHIR' => $l->tempat_lahir,
            'TGL_LAHIR' => $l->tanggal_lahir->indo(),
            'TGL_LULUS' => $g->tanggal_lulus->indo(),
            'PRODI_RESMI' => $p->nama_resmi, 'GELAR' => $p->gelar,
            'KOTA' => $pt->kota,            'TGL_IJAZAH' => $g->tanggal_ijazah->indo(),
            'JABATAN_KANAN' => 'Ketua Jurusan '.$p->jurusan->nama,
            'NAMA_DIREKTUR' => $dir->nama_gelar, 'NIP_DIREKTUR' => $dir->nip,
            'NAMA_KAJUR' => $kaj->nama_gelar,    'NIP_KAJUR' => $kaj->nip,
        ];
    }

    public function kekurangan(Lulusan $l): array   // alasan per baris
    {
        return array_keys(array_filter($this->data($l), fn ($v) => blank($v)));
    }
}
```

### Validasi PIN

```php
class PinIjazah implements ValidationRule
{
    public function __construct(private Lulusan $l) {}

    public function validate(string $attr, mixed $pin, Closure $fail): void
    {
        $prefix = PerguruanTinggi::first()->kode_pt . $this->l->prodi->kode_prodi;
        if (! preg_match('/^\d{21}$/', $pin))        $fail('PIN harus 21 digit angka.');
        elseif (! str_starts_with($pin, $prefix))    $fail("PIN harus diawali $prefix.");
        elseif (substr($pin, 11, 4) != $this->l->gelombang->tanggal_lulus->year)
                                                    $fail('Tahun pada PIN tidak sama dengan tahun lulus.');
    }
}
```

### Kuota tampil draft (aman dari klik ganda)

```php
public function buka(Lulusan $l, string $token): DraftTampilan
{
    return DB::transaction(function () use ($l, $token) {
        $l = Lulusan::whereKey($l->id)->lockForUpdate()->first();
        $terakhir = $l->tampilan()->latest('dibuka_at')->first();
        if ($terakhir && $terakhir->token === $token && $terakhir->dibuka_at->gt(now()->subMinutes(10))) {
            return $terakhir;                       // segarkan halaman, tidak dihitung
        }
        $ke = $l->tampilan()->count() + 1;
        abort_if($ke > $l->kuota_draft, 403, 'Kesempatan melihat draft sudah habis.');
        return $l->tampilan()->create(['ke' => $ke, 'token' => $token,
            'ip' => request()->ip(), 'user_agent' => request()->userAgent(), 'dibuka_at' => now()]);
    });
}
```

### Watermark draft (mPDF)

```php
$mpdf = new \Mpdf\Mpdf(['format' => 'A4-L']);
$mpdf->SetWatermarkText("DRAFT - BUKAN IJAZAH SAH - {$l->nim} - " . now()->format('d/m/Y H:i'), 0.12);
$mpdf->showWatermarkText = true;
$mpdf->WriteHTML(view('ijazah.' . $l->prodi->template, ['d' => $merge->data($l), 'draft' => true]));
```

### Pencocokan tracer

```php
public function cocokkan(TracerJawaban $j): ?Lulusan
{
    $nim = preg_replace('/\D/', '', preg_replace('/\.0$/', '', (string) $j->nim_mentah));
    if ($l = Lulusan::where('nim', $nim)->first()) { $j->cara_cocok = 'nim'; return $l; }

    $kandidat = Lulusan::whereHas('gelombang', fn ($q) => $q->whereYear('tanggal_lulus', $j->tahun_lulus))
        ->whereHas('prodi', fn ($q) => $q->where('label_tracer_kuesioner', $j->prodi_mentah))
        ->get()->first(fn ($l) => Str::lower(Str::ascii($l->nama)) === Str::lower(Str::ascii($j->nama_mentah)));
    if ($kandidat) $j->cara_cocok = 'nama';      // masuk antrean "Perlu konfirmasi"
    return $kandidat;
}
```

## Tahapan pengerjaan

Urutan dibuat agar verifikasi draft Gelombang 2 bisa dipakai lebih dulu, karena SK Tahap II sudah terbit 7 Desember 2026.

1. **Tahap 1 — Inti verifikasi**: data master, import gelombang + validasi, login lulusan, draft berwatermark dengan kuota 2 kali, tiga tanda tangan, pernyataan, kontak, pas foto, lembar verifikasi + QR, verifikasi admin jurusan, dasbor progres, log aktivitas.
2. **Tahap 2 — Cetak ijazah**: isian PIN + validasi, makro gabung-data, template per jenjang, kalibrasi printer, cetak satuan/per prodi, status cetak untuk jurusan, serah terima.
3. **Tahap 3 — Tracer**: import .xls HTML, pencocokan, daftar belum mengisi, pengingat WA/email, rekap + ekspor Excel sesuai format.
4. **Tahap 4 — Buku alumni**: buku per angkatan, bookmark prodi, pencarian, unduh PDF.
5. **Tahap 5 — Sumpah profesi** setelah format resmi tersedia, lalu fitur tambahan (legalisir, QR keaslian, ekspor PDDikti).

Yang perlu disiapkan bagian akademik sebelum Tahap 1: daftar kode prodi dan nama resmi prodi + gelar, daftar pejabat penandatangan beserta NIP dan masa jabatan, tanggal lulus dan tanggal ijazah per gelombang, serta keputusan apakah unggah KTP wajib untuk semua lulusan atau hanya yang datanya tidak sesuai.
