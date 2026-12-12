<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

/** Hasil verifikasi draft oleh lulusan: tiga komponen + tiga tanda tangan + pernyataan. */
class VerifikasiLulusan extends Model
{
    protected $table = 'verifikasi_lulusan';

    protected $guarded = [];

    protected $casts = [
        'nama_ok' => 'boolean', 'nim_ok' => 'boolean', 'ttl_ok' => 'boolean',
        'koreksi' => 'array', 'pernyataan_at' => 'datetime', 'lembar_diterima_at' => 'datetime',
    ];

    public const KOMPONEN = [
        'nama' => 'Nama lengkap',
        'nim' => 'NIM',
        'ttl' => 'Tempat dan tanggal lahir',
    ];

    public function penerimaLembar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lembar_diterima_oleh');
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }

    public function semuaSesuai(): bool
    {
        return $this->nama_ok && $this->nim_ok && $this->ttl_ok && $this->nik_status !== 'koreksi';
    }

    /** NIK usulan lulusan (tersimpan terenkripsi di koreksi.nik.benar). */
    public function nikUsulan(): ?string
    {
        $isi = $this->koreksi['nik']['benar'] ?? null;

        return $isi ? rescue(fn () => Crypt::decryptString($isi), null, false) : null;
    }

    public function labelNik(): string
    {
        return match ($this->nik_status) {
            'sesuai' => 'Sesuai',
            'diisi' => 'Diisi lulusan (sebelumnya kosong)',
            'koreksi' => 'Tidak sesuai, diusulkan NIK lain',
            default => '—',
        };
    }
}
