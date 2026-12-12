<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatProses extends Model
{
    protected $table = 'riwayat_proses';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['data' => 'array', 'terjadi_at' => 'datetime'];
}
