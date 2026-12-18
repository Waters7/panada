<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Arsip berkas SK di Data Master (SK yudisium, SK lulusan, SK wisuda, lainnya). */
class DokumenSk extends Model
{
    protected $table = 'dokumen_sk';

    protected $guarded = ['id'];

    protected $casts = ['tanggal' => 'date'];

    public const JENIS = [
        'yudisium' => 'SK Yudisium',
        'lulusan' => 'SK Lulusan',
        'wisuda' => 'SK Wisuda',
        'lainnya' => 'SK lainnya',
    ];

    public function gelombang(): BelongsTo
    {
        return $this->belongsTo(GelombangYudisium::class, 'gelombang_id');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function jenisLabel(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }
}
