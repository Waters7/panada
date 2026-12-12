<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu kali unggah ekspor tracer; cakupan_per = tanggal ekspor, agar rekap bisa dibandingkan antarwaktu. */
class TracerImport extends Model
{
    protected $table = 'tracer_import';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['cakupan_per' => 'date'];
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(TracerJawaban::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function terbaru(): ?self
    {
        return static::query()->orderByDesc('cakupan_per')->orderByDesc('id')->first();
    }
}
