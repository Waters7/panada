<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu catatan tindak lanjut petugas atas permintaan bantuan (terlihat oleh pelapor). */
class BantuanTindakLanjut extends Model
{
    protected $table = 'bantuan_tindak_lanjut';

    protected $guarded = ['id'];

    public function permintaan(): BelongsTo
    {
        return $this->belongsTo(PermintaanBantuan::class, 'permintaan_bantuan_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
