<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SumpahPeserta extends Model
{
    protected $table = 'sumpah_peserta';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['hadir_at' => 'datetime'];
    }

    public function acara(): BelongsTo
    {
        return $this->belongsTo(SumpahAcara::class, 'sumpah_acara_id');
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }
}
