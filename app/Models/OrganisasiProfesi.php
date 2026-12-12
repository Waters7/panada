<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Organisasi profesi yang menyaksikan sumpah/janji profesi (PPNI, IBI, PAFI, …). */
class OrganisasiProfesi extends Model
{
    protected $table = 'organisasi_profesi';

    protected $guarded = ['id'];

    public function prodi(): HasMany
    {
        return $this->hasMany(Prodi::class);
    }
}
