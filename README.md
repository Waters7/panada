# PANADA — Portal Alumni dan Data Akademik

Portal akademik dan alumni Poltekkes Kemenkes Manado: verifikasi draft ijazah → cetak → tanda tangan → penyerahan, plus tracer study, buku alumni, sumpah profesi, dan perbaikan ijazah.

- Stack: Laravel 13, Livewire 4, Tailwind 4, Fortify (2FA), MySQL 8.
- Spesifikasi: `docs/SPEC.md` · Rencana: `docs/PLAN.md` · **Panduan admin & produksi: `docs/PANDUAN-ADMIN.md`**

## Mulai cepat (lokal)

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed
npm run build
composer dev
```

Tes: `./vendor/bin/pest`. Data asli kampus (Excel ijazah, SK, ekspor tracer, daftar pegawai) tidak pernah di-commit; taruh di `storage/app/private/import/`.
