# Format berkas impor & aturan validasi

Semua contoh di bawah diambil dari berkas asli kampus (Desember 2026). Berkas asli TIDAK disertakan di kit; untuk tes pakai `tests/fixtures/` (nama fiktif, struktur sama, anomali sama).

## 1. Excel ijazah per prodi (format Gelombang 1)

Satu berkas per prodi, satu sheet. Baris header diawali sel `NO`. Kolom:

| Kolom | Contoh | Catatan |
| --- | --- | --- |
| NO | 1 | |
| PIN | 405025143012026100007 | Teks 21 digit. Bisa kosong, atau berisi teks "Belum ada PIN" (anggap kosong) |
| No Pokok PS | 14301 | Kode prodi 5 digit |
| NIM | 711430122099 | Bisa angka atau teks |
| NAMA MAHASISWA | Rivaldo Christian Mandagi | |
| TEMPAT LAHIR | Kawangkoan | |
| TANGGAL LAHIR | 13 Januari 2004 | Teks Indonesia; kadang tanggal Excel atau angka serial (mis. 38669) |
| Program Studi | Program Studi Keperawatan Program Sarjana Terapan | Nama resmi |
| Gelar | Sarjana Terapan Keperawatan (S.Tr.Kep.) | |
| NIK | 7171092908050004 | 16 digit. Di beberapa berkas kolom ini **bergeser** dan berisi L/P |
| JENIS KELAMIN | Perempuan / P / Wanita / Laki-laki / Pria / L | Normalisasi ke L/P |
| AGAMA | Kristen / Protestan / Kristen Protestan / islam | Normalisasi ke daftar baku |
| IPK | 3.9 / "3,95" / 3.8859649 | Simpan desimal 2 angka |
| PREDIKAT | Pujian / Sangat Memuaskan / Memuaskan | |
| KET, Draf, Print | | Opsional, abaikan |

## 2. Lampiran SK Yudisium (Gelombang 2 dst.)

SK berbentuk PDF; tabel per prodi: `No, Nama, NIM, Tempat Tanggal Lahir, JK, Agama, IPK, Predikat`. Untuk impor, bagian akademik menyalin ke **template Excel PANADA** (`templates/import_yudisium_template.xlsx`) dengan kolom:

`kode_prodi, nim, nama, tempat_tanggal_lahir, jk, agama, ipk, predikat, nik, pin`

`tempat_tanggal_lahir` dipisah otomatis: koma pertama, atau batas huruf→angka bila tanpa koma ("Manado25 April 2005", "Kotamobagu,17 Mei 2004", "Pondan, 9 Januari \n2005"). Hasil pemisahan ditampilkan untuk dikonfirmasi admin.

Data gelombang dari SK: nomor SK (mis. HK.02.03/F.XXX/3751/2026), tanggal SK, tanggal lulus (= tanggal yudisium), tanggal ijazah, tanggal wisuda.

## 3. Aturan validasi impor

| Aturan | Tindakan | Contoh nyata |
| --- | --- | --- |
| NIM sesuai pola prodi/kelas (Reguler 12 digit, RPL 11 digit) | Tandai "periksa NIM" | 7711341123905 (13 digit), 71133512501 (RPL, 11 digit) |
| Umur saat lulus 17–60 tahun | Tandai | tanggal lahir 14 Maret 2024 |
| NIK 16 digit angka; kolom NIK berisi L/P | Tolak berkas: "kolom bergeser" | berkas D3 Kep, Ners, STr Kep, Promkes |
| PIN kosong atau 21 digit + prefiks 405025+kode prodi | Teks → kosong; salah prefiks → tolak baris | "Belum ada PIN" (2 baris STr Sanitasi Lingkungan) |
| PIN unik | Tolak baris | |
| NIM unik per gelombang | Perbarui bila sama, catat di riwayat | |
| Tanggal angka 5 digit | Konversi serial Excel (1899-12-30 + n hari) dan tampilkan untuk dikonfirmasi | 38669 → 13 November 2005 |
| Email domain salah ketik | Saran saat lulusan mengisi | gamil.com → gmail.com |

Laporan impor: jumlah masuk / ditolak / ditandai, dan tombol unduh baris bermasalah (Excel) untuk diperbaiki lalu diunggah ulang.

## 4. Struktur PIN (Nomor Ijazah Nasional)

`405025` (kode PT, 6) + `14301` (kode prodi, 5) + `2026` (tahun lulus, 4) + `1` (1 digit, dari PISN) + `00007` (urut, 5) = 21 digit. Pada data contoh digit ke-16 bernilai 1 untuk Diploma/Sarjana Terapan dan 2 untuk Profesi; aplikasi tidak memvalidasi digit ini.

## 5. Kode prodi yang sudah diketahui

| Kode | Nama resmi | Gelar | Jurusan |
| --- | --- | --- | --- |
| 14901 | Program Studi Pendidikan Profesi Ners Program Profesi | Ners (Ns.) | Keperawatan |
| 14301 | Program Studi Keperawatan Program Sarjana Terapan | Sarjana Terapan Keperawatan (S.Tr.Kep.) | Keperawatan |
| 14401 | Program Studi Keperawatan Program Diploma Tiga | Ahli Madya Keperawatan (A.Md.Kep.) | Keperawatan |
| 13331 | Program Studi Promosi Kesehatan Program Sarjana Terapan | Sarjana Terapan Kesehatan (S.Tr.Kes.) | Keperawatan |
| 15301 | Program Studi Kebidanan Program Sarjana Terapan | Sarjana Terapan Kebidanan (S.Tr.Keb.) | Kebidanan (kelas RPL) |
| (belum ada) | Program Studi Kebidanan Program Diploma Tiga | Ahli Madya Kebidanan (A.Md.Keb.) | Kebidanan |
| 13311 | Program Studi Gizi dan Dietetika Program Sarjana Terapan | Sarjana Terapan Gizi dan Dietetika (S.Tr.Gz.) | Gizi (Reguler & RPL) |
| 13411 | Program Studi Gizi Program Diploma Tiga | Ahli Madya Gizi (A.Md.Gz.) | Gizi |
| 13351 | Program Studi Sanitasi Lingkungan Program Sarjana Terapan | Sarjana Terapan Kesehatan (S.Tr.Kes.) | Kesehatan Lingkungan (Reguler & RPL) |
| 13451 | Program Studi Sanitasi Program Diploma Tiga | Ahli Madya Kesehatan (A.Md.Kes.) | Kesehatan Lingkungan |
| 12402 | Program Studi Kesehatan Gigi Program Diploma Tiga | Ahli Madya Kesehatan (A.Md.Kes.) | Kesehatan Gigi |
| 48401 | Program Studi Farmasi Program Diploma Tiga | Ahli Madya Farmasi (A.Md.Farm.) | Farmasi |
| 13453 | Program Studi Teknologi Laboratorium Medis Program Diploma Tiga | Ahli Madya Kesehatan (A.Md.Kes.) | Teknologi Laboratorium Medis |

Penandatangan yang diketahui (data master, dengan masa jabatan):
- Direktur: Dr. Hanung Prasetya, S.Kp., M.Si. — NIP 19710404 199403 1 002
- Ketua Jurusan Keperawatan: Maykel Alfian Kiling, S.Pd., S.Kep., Ns., M.Kep. — NIP 19750419 199903 1 002
- Ketua Jurusan Kesehatan Lingkungan: Steven Jacub Soenjono, SKM., M.Sc. — NIP 19770922 200212 1 001
- Jurusan lain: diisi admin di data master.

## 6. Ekspor tracer study (`Tracer_Poltekkes__dd-mm-yyyy.xls`)

Berkas berekstensi .xls tetapi isinya **tabel HTML** (satu `<table>`, 50 kolom, satu baris per akun). Baca dengan parser HTML (mis. `DOMDocument`), bukan PhpSpreadsheet Xls reader.

Kolom yang dipakai untuk rekap & pencocokan:

| Kolom | Nilai |
| --- | --- |
| NIM | angka (kadang ".0" di akhir) |
| Tanggal Lulus | YYYY-MM-DD |
| Nama Lengkap | huruf besar; kosong = akun tanpa jawaban |
| Nomor HP (WA aktif), Email aktif | kontak |
| Asal Program Studi | "(D3) Keperawatan", "(D4) Gizi dan Dietetika", "(Profesi) Pendidikan Profesi Ners", "()" |
| Apakah Anda saat ini sedang bekerja? | Ya / Tidak / kosong |
| Jenis tempat kerja | Pemerintah (Puskesmas, RSUD, dll.) / Swasta (RS Swasta, Klinik, Apotek, dll.) / Non-fasyankes (Asuransi, NGO, dll.) / Luar Negeri |
| Kapan Anda mendapatkan pekerjaan pertama setelah lulus? | YYYY-MM-DD |
| Negara Tempat Bekerja | teks |
| Apakah Anda melanjutkan studi setelah lulus? | Ya / Tidak |

Simpan **semua** 50 kolom di `tracer_jawaban.data` (JSON). Daftar lengkap kolom ada di `tests/fixtures/tracer_contoh.xls`.

## 7. Rekap tracer (`templates/rekap_tracer_format.xlsx`)

Sheet `REKAPAN`. Judul B1:O2 "REKAPAN HASIL TRACER STUDY POLTEKKES KEMENKES MANADO", B3:O4 "LULUSAN TAHUN {tahun}". Header baris 6–7:

JURUSAN | PRODI | JML LULUSAN | MENGISI TRACER STUDY (YA, TIDAK) | BEKERJA (YA, TIDAK) | BEKERJA di FASYANKES (YA, TIDAK) | MASA TUNGGU ALUMNI BEKERJA di FASYANKES (< 3 bulan, 3 - 6 bulan, 7 - 12 bulan, > 1 tahun) | BEKERJA DI LUAR NEGERI | MELANJUTKAN PENDIDIKAN

Baris data 8–22 (label prodi rekap):

| Jurusan | Prodi (label rekap) |
| --- | --- |
| KEPERAWATAN | NERS, D4, PROMKES, D3 |
| KEBIDANAN | D3, D4 RPL |
| SANITASI | D4, D3, D4 RPL |
| GIZI | D4, D3, D4 RPL |
| KESGI | D3 REG |
| FARMASI | D3 REG |
| TLM | D3 REG |

Kolom F (TIDAK mengisi) = `=D-E`. Baris 23 TOTAL (`=SUM(D8:D22)`), 24 REKAP HASIL (SUM per kolom), 25 JUMLAH PER KELOMPOK, 26 PERSENTASE (`=IFERROR(x24/x23,"n.a.")`). Baris 28 dst.: catatan cakupan dan aturan hitung (lihat SPEC, Modul 3).
