<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CetakBatch extends Model
{
    protected $table = 'cetak_batch';

    protected $guarded = [];

    public function cetak(): HasMany
    {
        return $this->hasMany(CetakIjazah::class);
    }
}
