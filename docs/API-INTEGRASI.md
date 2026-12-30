# API integrasi PANADA (v1)

API untuk aplikasi yang dikembangkan tim IT. Semuanya baca-saja, kecuali kiriman riwayat organisasi dari BRUDEL. Semua jawaban berbentuk JSON.

- Alamat dasar: `https://panada.poltekkes-manado.ac.id/api/v1`
- Token: dibuat super admin di menu **Pengaturan → Integrasi Aplikasi**, satu token per aplikasi. Token hanya tampil sekali.
- Simpan token di server (berkas `.env`). Jangan taruh di JavaScript, aplikasi HP, atau repositori.
- Batas: 120 permintaan per menit per aplikasi.

NIK, PIN, tempat dan tanggal lahir, agama, email, dan nomor WhatsApp **tidak dikirim**. Yang tersedia hanya penanda `ada_nik` dan `ada_pin`.

## Contoh

```bash
curl -H "Authorization: Bearer $PANADA_TOKEN" -H "Accept: application/json" \
  "https://panada.poltekkes-manado.ac.id/api/v1/lulusan/711430126901"
```

```php
$r = Http::withToken(config('services.panada.token'))->acceptJson()
    ->get('https://panada.poltekkes-manado.ac.id/api/v1/lulusan', ['per_halaman' => 200]);
```

## Alamat

| Alamat | Izin | Isi |
|---|---|---|
| `GET /prodi` | `prodi.baca` | Perguruan tinggi, semua prodi, dan jurusannya |
| `GET /gelombang` | `gelombang.baca` | Gelombang yudisium, nomor SK, tanggal, jumlah lulusan |
| `GET /agenda` | `agenda.baca` | Agenda yudisium, sumpah profesi, dan wisuda yang tanggalnya sudah ditetapkan |
| `GET /lulusan` | `lulusan.baca` | Daftar lulusan per halaman |
| `GET /lulusan/{nim}` | `lulusan.baca` | Satu lulusan |
| `POST /riwayat-organisasi` | `organisasi.tulis` | Mengirim riwayat organisasi lulusan |

Penyaring `GET /lulusan` (semua boleh kosong):

| Parameter | Isi |
|---|---|
| `diubah_sejak` | Waktu ISO 8601, mis. `2026-12-17T09:00:00+08:00`. Tanda `+` harus dikirim sebagai `%2B` |
| `kode_prodi`, `kelas` | Kode 5 digit; `Reguler` atau `RPL`. Kode yang sama bisa dipakai dua kelas |
| `gelombang` | `id` dari `GET /gelombang` |
| `tahap` | 0 sampai 9 |
| `per_halaman` | 1 sampai 200, bawaan 100 |
| `cursor` | Nilai `berikutnya` dari jawaban sebelumnya |

Jawaban `GET /lulusan` (data fiktif):

```json
{
  "data": [{
    "nim": "711430126901", "nama": "Calon Fiktif Satu", "jk": "P",
    "prodi": { "kode_prodi": "14301", "kelas": "Reguler", "jenjang": "STr", "nama": "…", "jurusan": "…" },
    "gelombang": { "id": 1, "nama": "Tahap II", "tahun_akademik": "2025/2026", "nomor_sk": null, "tanggal_sk": null,
      "tanggal_lulus": "2026-12-07", "tanggal_ijazah": "2026-12-17", "tanggal_wisuda": "2026-12-17" },
    "ipk": 3.75, "predikat": "Pujian", "judul_tugas_akhir": null,
    "tahap": { "kode": 8, "nama": "Siap diambil" }, "ijazah_diterima": false,
    "ada_nik": true, "ada_pin": true, "diperbarui_at": "2026-12-17T09:15:00+08:00"
  }],
  "berikutnya": null,
  "waktu_server": "2026-12-17T10:00:00+08:00"
}
```

`GET /lulusan/{nim}` mengembalikan satu objek yang sama di dalam `data`.

## Agenda

`GET /agenda` selalu mengirim daftar lengkap. Agenda yang tidak lagi ada di daftar berarti dibatalkan atau tanggalnya belum pasti, jadi hapus salinannya.

```json
{ "data": [
  { "id": "yudisium-1", "jenis": "yudisium", "judul": "Yudisium Tahap II · TA 2025/2026", "mulai": "2026-12-07", "selesai": "2026-12-07" },
  { "id": "wisuda-2026-12-17", "jenis": "wisuda", "judul": "Wisuda Poltekkes Kemenkes Manado", "mulai": "2026-12-17", "selesai": "2026-12-17" }
] }
```

`jenis`: `yudisium`, `sumpah_profesi` (hanya bila tanggal sumpah gelombang diisi), atau `wisuda` (satu per tanggal walau diikuti beberapa gelombang).

## TINUTUAN

TINUTUAN memakai `GET /lulusan/{nim}` saat legalisir dan buku tamu, `GET /agenda` untuk kalender, serta `GET /prodi` untuk data master. Token untuk TINUTUAN: izin `lulusan.baca`, `agenda.baca`, dan `prodi.baca`. Nomor ijazah tidak dikirim; petugas mencatatnya dari ijazah asli.

## Riwayat organisasi dari BRUDEL

`POST /riwayat-organisasi`, maksimal 100 NIM per permintaan. Isi untuk satu NIM **menggantikan** seluruh riwayat organisasi NIM itu, jadi boleh dikirim ulang. `riwayat` kosong menghapus riwayatnya.

```json
{ "data": [{ "nim": "711430126901", "riwayat": [
  { "organisasi": "BEM", "kategori": "Lembaga Kemahasiswaan", "peran": "Ketua", "divisi": null,
    "periode": "2025/2026", "mulai": "2025-09-01", "selesai": "2026-08-31" }
] }] }
```

Jawaban: `{"disimpan": 1, "tidak_ditemukan": []}`. Hanya `organisasi` dan `peran` yang wajib. Hasilnya tampil di Data Alumni dan halaman detail lulusan.

BRUDEL membaca `GET /lulusan` setiap hari. Mahasiswa yang `gelombang.tanggal_lulus`-nya sudah tiba menjadi alumni di BRUDEL, lalu riwayat organisasinya dikirim ke alamat ini. Token untuk BRUDEL: izin `lulusan.baca` dan `organisasi.tulis`.

## Menyalin data secara berkala

1. Pertama kali: ambil `GET /lulusan?per_halaman=200`, ulangi dengan `cursor=<berikutnya>` sampai `berikutnya` bernilai `null`.
2. Simpan `waktu_server` dari halaman **pertama**.
3. Berikutnya: kirim waktu itu sebagai `diubah_sejak`, perbarui data dengan kunci `nim`. Perubahan SK atau tanggal gelombang ikut terhitung.
4. Data yang dihapus atau NIM yang dikoreksi tidak muncul di `diubah_sejak`, jadi salin ulang seluruhnya secara berkala (mis. mingguan).

Pakai `nim` sebagai kunci lulusan dan `kode_prodi` + `kelas` sebagai kunci prodi.

## Kode jawaban

| Kode | Arti |
|---|---|
| 200 | Berhasil |
| 401 | Token salah, dimatikan, atau kedaluwarsa |
| 403 | Token tidak punya izin, atau alamat IP server tidak terdaftar |
| 404 | NIM tidak ditemukan |
| 422 | Parameter salah (rincian di `errors`) |
| 429 | Terlalu banyak permintaan; tunggu sesuai `Retry-After` |

Setiap permintaan dengan token sah dicatat (alamat, jawaban, IP) dan disimpan 180 hari. Kolom baru bisa ditambahkan sewaktu-waktu, jadi abaikan kolom yang tidak dikenal.
