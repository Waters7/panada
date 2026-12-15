<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Isian tanda terima dari HP lulusan; dipakai petugas saat menyimpan tanda terima di loket. */
class PengisianTandaTerima extends Model
{
    protected $table = 'pengisian_tanda_terima';

    protected $guarded = ['id'];

    protected $casts = ['pemeriksaan_ok' => 'boolean'];

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }
}
