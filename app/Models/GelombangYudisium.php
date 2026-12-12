<?php

namespace App\Models;

use App\Enums\TahapSumprof;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GelombangYudisium extends Model
{
    protected $table = 'gelombang_yudisium';

    protected $guarded = [];

    protected $casts = [
        'tanggal_sk' => 'date', 'tanggal_lulus' => 'date', 'tanggal_ijazah' => 'date',
        'tanggal_wisuda' => 'date', 'batas_verifikasi' => 'date', 'draft_dibuka' => 'boolean',
        'tahap_sumprof' => TahapSumprof::class,
        'tanggal_sumpah' => 'date',
        'nomor_sumpah' => 'array',
    ];

    /** Calon: SK yudisium belum terbit (nomor SK kosong); data diisi admin jurusan dari template calon. */
    public function calon(): bool
    {
        return blank($this->nomor_sk);
    }

    /** Draft boleh dibuka lulusan: admin sudah membuka dan tanggal ijazah sudah ditetapkan. */
    public function draftSiap(): bool
    {
        return $this->draft_dibuka && $this->tanggal_ijazah !== null;
    }

    public function lulusan(): HasMany
    {
        return $this->hasMany(Lulusan::class, 'gelombang_id');
    }

    public function label(): string
    {
        return $this->nama.' · '.$this->tanggal_lulus?->format('Y');
    }
}
