<?php

namespace App\Models;

use App\Support\Tanggal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu keanggotaan atau jabatan organisasi kemahasiswaan. Sumbernya BRUDEL; tidak diubah dari PANADA. */
class RiwayatOrganisasi extends Model
{
    protected $table = 'riwayat_organisasi';

    protected $guarded = ['id'];

    protected $casts = ['mulai' => 'date', 'selesai' => 'date'];

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }

    public function masa(): string
    {
        return implode(' – ', array_filter([$this->mulai ? Tanggal::indo($this->mulai) : null, $this->selesai ? Tanggal::indo($this->selesai) : null]));
    }
}
