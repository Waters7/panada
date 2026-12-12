<?php

namespace App\Models;

use App\Enums\TahapPerbaikan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Perbaikan ijazah (SPEC Modul 7): PIN baru wajib (≠ PIN lama), baris Tertulis → Seharusnya.
 * PIN disimpan terenkripsi; keunikan lewat pin_baru_hash.
 */
class PerbaikanIjazah extends Model
{
    protected $table = 'perbaikan_ijazah';

    protected $guarded = ['id', 'pin_baru_hash'];

    protected $hidden = ['pin_lama', 'pin_baru'];

    /** Jenis data yang bisa diperbaiki → kunci makro ijazah lama (IjazahMerge). */
    public const KOMPONEN = [
        'nama' => ['Nama', 'NAMA'],
        'nim' => ['NIM', 'NIM'],
        'tempat' => ['Tempat lahir', 'TEMPAT_LAHIR'],
        'tgl' => ['Tanggal lahir', 'TGL_LAHIR'],
        'prodi' => ['Program studi', 'PRODI_RESMI'],
        'gelar' => ['Gelar', 'GELAR'],
        'lulus' => ['Tanggal lulus', 'TGL_LULUS'],
        'lain' => ['Lainnya', null],
    ];

    protected function casts(): array
    {
        return [
            'pin_lama' => 'encrypted',
            'pin_baru' => 'encrypted',
            'baris' => 'array',
            'tahap' => TahapPerbaikan::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $p) {
            $p->pin_baru_hash = Lulusan::hash((string) $p->pin_baru);
        });
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function scopeBerjalan(Builder $q): Builder
    {
        return $q->where('tahap', '<', TahapPerbaikan::Diserahkan->value);
    }

    /** PIN sudah dipakai di ijazah lain atau perbaikan lain? */
    public static function pinTerpakai(string $pin, ?int $kecualiId = null): bool
    {
        $h = Lulusan::hash($pin);

        return Lulusan::where('pin_hash', $h)->exists()
            || static::where('pin_baru_hash', $h)->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))->exists();
    }
}
