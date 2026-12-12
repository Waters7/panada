<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Keputusan admin jurusan atas lembar verifikasi: setuju atau kembalikan (catatan wajib). */
class VerifikasiJurusan extends Model
{
    protected $table = 'verifikasi_jurusan';

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
