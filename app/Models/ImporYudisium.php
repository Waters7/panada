<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Laporan satu kali impor data yudisium / Excel ijazah. */
class ImporYudisium extends Model
{
    protected $table = 'impor_yudisium';

    protected $guarded = [];

    protected $casts = ['baris_bermasalah' => 'array'];

    public function gelombang(): BelongsTo
    {
        return $this->belongsTo(GelombangYudisium::class, 'gelombang_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
