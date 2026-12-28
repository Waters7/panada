<?php

namespace App\Models;

use App\Enums\TahapSumprof;
use App\Support\Tanggal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GelombangYudisium extends Model
{
    protected $table = 'gelombang_yudisium';

    protected $guarded = [];

    protected $casts = [
        'tanggal_sk' => 'date', 'tanggal_lulus' => 'date', 'tanggal_ijazah' => 'date',
        'tanggal_wisuda' => 'date', 'batas_verifikasi' => 'date', 'draft_dibuka' => 'boolean', 'tanggal_sementara' => 'boolean',
        'tahap_sumprof' => TahapSumprof::class,
        'tanggal_sumpah' => 'date',
        'nomor_sumpah' => 'array',
        'format_sumpah' => 'array',   // lihat App\Services\FormatSumprof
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

    /** Tanggal lulus untuk pilihan gelombang; tanggal perkiraan tidak pernah ditampilkan sebagai tanggal pasti. */
    public function ketTanggal(): string
    {
        return $this->tanggal_sementara ? $this->tanggal_lulus->format('Y').', tanggal belum ditetapkan' : (string) Tanggal::indo($this->tanggal_lulus);
    }

    public function label(): string
    {
        return $this->nama.' · '.$this->tanggal_lulus?->format('Y');
    }
}
