<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        return $this->nama_ok && $this->nim_ok && $this->ttl_ok;
    }
}
