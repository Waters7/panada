<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

/**
 * Satu baris ekspor tracer. Seluruh 50 kolom disimpan di `data`;
 * kolom data pribadi (NIK, tanggal lahir) dienkripsi per nilai.
 */
class TracerJawaban extends Model
{
    protected $table = 'tracer_jawaban';

    protected $guarded = ['id'];

    public const KOLOM_RAHASIA = ['NIK', 'Tanggal Lahir'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'tanggal_lulus' => 'date',
            'tgl_kerja_pertama' => 'date',
            'ada_jawaban' => 'boolean',
            'bekerja' => 'boolean',
            'lanjut_studi' => 'boolean',
            'perlu_konfirmasi' => 'boolean',
        ];
    }

    /** @param  array<string, ?string>  $baris */
    public static function bungkusData(array $baris): array
    {
        foreach (self::KOLOM_RAHASIA as $k) {
            if (($baris[$k] ?? null) !== null) {
                $baris[$k] = 'enc:'.Crypt::encryptString((string) $baris[$k]);
            }
        }

        return $baris;
    }

    /** Data lengkap dengan kolom rahasia sudah dibuka. */
    public function dataTerbuka(): array
    {
        return array_map(fn ($v) => is_string($v) && str_starts_with($v, 'enc:') ? Crypt::decryptString(substr($v, 4)) : $v, $this->data ?? []);
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(TracerImport::class, 'tracer_import_id');
    }

    public function lulusan(): BelongsTo
    {
        return $this->belongsTo(Lulusan::class);
    }

    /** Sudah dicocokkan dan tidak menunggu konfirmasi: dipakai dalam hitungan. */
    public function scopeTerhitung(Builder $q): Builder
    {
        return $q->whereNotNull('lulusan_id')->where('perlu_konfirmasi', false);
    }

    public function fasyankes(): bool
    {
        return (bool) preg_match('/^(Pemerintah|Swasta)\b/i', (string) $this->jenis_tempat_kerja);
    }

    public function luarNegeri(): bool
    {
        $negara = trim((string) $this->negara_kerja);

        return $this->bekerja && (str_starts_with(strtolower((string) $this->jenis_tempat_kerja), 'luar negeri')
            || ($negara !== '' && strtolower($negara) !== 'indonesia'));
    }
}
