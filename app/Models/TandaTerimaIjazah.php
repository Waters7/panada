<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tanda terima ijazah (SPEC Modul 6). Satu-satunya jalan ke tahap "Diterima".
 * diisi_oleh: lulusan (di loket, TTD penerima + petugas) | admin (saat wisuda, wajib bukti daftar terima).
 */
class TandaTerimaIjazah extends Model
{
    protected $table = 'tanda_terima_ijazah';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'diterima_at' => 'datetime',
            'dokumen_diterima' => 'array',
            'pemeriksaan_ok' => 'boolean',
        ];
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function cetak(): BelongsTo
    {
        return $this->belongsTo(CetakIjazah::class, 'cetak_ijazah_id');
    }

    /** Label cara penyerahan untuk tampilan dan PDF. */
    public function caraLabel(): string
    {
        return $this->cara === 'wisuda' ? 'Diberikan saat wisuda' : 'Diserahkan di loket akademik';
    }

    /** @return list<string> */
    public function dokumenLabel(): array
    {
        $daftar = config('panada.tanda_terima.dokumen');

        return array_values(array_map(fn ($k) => $daftar[$k] ?? $k, $this->dokumen_diterima ?? []));
    }
}
