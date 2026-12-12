---
description: Cek mutu sebelum commit (Pint, Pest, aturan domain PANADA)
---

1. Jalankan `./vendor/bin/pint --dirty` lalu `./vendor/bin/pest`.
2. Periksa perubahan yang belum di-commit (`git diff`) terhadap "Aturan domain yang TIDAK boleh dilanggar" di `CLAUDE.md`, terutama: kuota draft & lockForUpdate, watermark server-side, validasi PIN, scope siapCetak, perubahan tahap lewat `pindahTahap()`, hak akses cetak, tanda terima, PIN baru pada perbaikan.
3. Pastikan tidak ada berkas data asli (SK, Excel ijazah, ekspor tracer, NIK) yang ikut ter-stage, dan tidak ada warna hex baru di Blade.
4. Laporkan temuan sebagai daftar singkat: berkas:baris — masalah — saran.
