---
description: Kerjakan satu milestone PANADA dari docs/PLAN.md (contoh: /milestone M2)
argument-hint: M0 | M1 | ... | M9
---

Kerjakan milestone **$ARGUMENTS** dari `docs/PLAN.md`.

1. Baca `CLAUDE.md`, bagian milestone $ARGUMENTS di `docs/PLAN.md`, prompt-nya di `docs/PROMPTS.md`, dan bagian `docs/SPEC.md` yang relevan. Bila menyentuh impor baca `docs/DATA-FORMATS.md`; bila menyentuh dokumen cetak baca `docs/FORMAT-CETAK.md`; bila menyentuh tampilan buka layar yang sama di `design/prototype/index.html` dan `design/screenshots/`.
2. Tulis rencana singkat (berkas yang dibuat/diubah, tabel, rute, tes) lalu tunggu persetujuan saya bila milestone ini menambah tabel atau paket baru.
3. Implementasikan. Tulis tes Pest untuk setiap kriteria penerimaan yang bisa dites otomatis.
4. Jalankan `./vendor/bin/pint --dirty` dan `./vendor/bin/pest`. Perbaiki sampai hijau.
5. Centang kriteria penerimaan yang terpenuhi di `docs/PLAN.md`; tulis di bawahnya apa yang belum dan kenapa.
6. Ringkas hasilnya dalam 5 baris dan sarankan pesan commit.
