<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jawaban tracer satu alumni yang diisikan petugas. Jawaban dari ekspor SI-Poltekkes selalu didahulukan.
 * lulusan_id hanya terisi bila alumninya ada di data lulusan PANADA (2026 ke atas).
 */
class TracerManual extends Model
{
    protected $table = 'tracer_manual';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'lanjut_studi' => 'boolean',
            'bekerja' => 'boolean',
            'tahun_lulus' => 'integer',
            'sesuai_profesi' => 'boolean',
            'tgl_kerja_pertama' => 'date',
        ];
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Bentuk yang dipakai rekap (tidak disimpan). */
    public function sebagaiJawaban(): TracerJawaban
    {
        return new TracerJawaban([
            'lulusan_id' => $this->lulusan_id,
            'ada_jawaban' => true,
            'bekerja' => $this->bekerja,
            'jenis_tempat_kerja' => $this->jenis_tempat_kerja,
            'tgl_kerja_pertama' => $this->tgl_kerja_pertama,
            'negara_kerja' => $this->negara,
            'lanjut_studi' => $this->lanjut_studi,
        ]);
    }
}
