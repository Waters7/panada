<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DraftTampilan extends Model
{
    protected $table = 'draft_tampilan';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['dibuka_at' => 'datetime'];
}
