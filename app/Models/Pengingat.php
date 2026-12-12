<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan pengingat tracer (WA/email) per lulusan. */
class Pengingat extends Model
{
    protected $table = 'pengingat';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['dikirim_at' => 'datetime'];
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }
}
