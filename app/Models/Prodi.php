<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prodi extends Model
{
    protected $table = 'prodi';

    protected $guarded = [];

    protected $casts = ['wajib_sumpah' => 'boolean'];

    public function organisasiProfesi(): BelongsTo
    {
        return $this->belongsTo(OrganisasiProfesi::class);
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function lulusan(): HasMany
    {
        return $this->hasMany(Lulusan::class);
    }
}
