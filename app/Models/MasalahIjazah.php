<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penanda ijazah bermasalah. Selama terbuka, lulusan tidak bisa naik ke Siap cetak dst. */
class MasalahIjazah extends Model
{
    protected $table = 'masalah_ijazah';

    protected $guarded = [];

    protected $casts = ['target_selesai' => 'date'];

    public const KATEGORI = [
        'Data tidak sesuai KTP/ijazah lama',
        'NIM/NIK bermasalah',
        'PIN bermasalah',
        'Salah cetak/blanko rusak',
        'Menunggu dokumen',
        'Administrasi belum selesai',
        'Lainnya',
    ];

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penanggung_jawab_id');
    }

    public function pembuka(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_oleh');
    }
}
