<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log cetak per lulusan (cetakan ke-n, alasan cetak ulang, petugas). */
class CetakIjazah extends Model
{
    protected $table = 'cetak_ijazah';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['dicetak_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }
}
