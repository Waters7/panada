<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Acara sumpah profesi (SPEC Modul 4, kerangka). */
class SumpahAcara extends Model
{
    protected $table = 'sumpah_acara';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['waktu' => 'datetime', 'rohaniawan' => 'array', 'prodi_ids' => 'array', 'nomor_naskah' => 'array', 'rohaniawan_ttd' => 'array'];
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(SumpahPeserta::class);
    }
}
