<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penandatangan extends Model
{
    protected $table = 'penandatangan';

    protected $guarded = [];

    protected $casts = ['mulai' => 'date', 'selesai' => 'date'];

    public const JABATAN = ['direktur' => 'Direktur', 'wadir_akademik' => 'Wakil Direktur Bidang Akademik', 'kajur' => 'Ketua Jurusan'];

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    /** Pejabat yang menjabat pada tanggal tertentu (mis. tanggal ijazah). */
    public static function aktif(string $jabatan, ?int $jurusanId, \DateTimeInterface $pada): ?self
    {
        return static::query()
            ->where('jabatan', $jabatan)
            ->when($jurusanId, fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->whereDate('mulai', '<=', $pada)
            ->where(fn ($q) => $q->whereNull('selesai')->orWhereDate('selesai', '>=', $pada))
            ->orderByDesc('mulai')
            ->first();
    }
}
