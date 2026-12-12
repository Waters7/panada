<?php

namespace App\Services;

use App\Models\TracerImport;
use App\Models\TracerJawaban;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Impor ekspor tracer (HTML berekstensi .xls) → tracer_jawaban, sekaligus mencocokkan ke lulusan. */
class TracerImporter
{
    public function __construct(private TracerHtmlReader $pembaca, private TracerMatcher $pencocok) {}

    public function impor(string $path, string $namaBerkas, User $oleh, ?string $cakupan = null): TracerImport
    {
        $baris = $this->pembaca->baca($path);
        if (! $baris || ! array_key_exists('NIM', $baris[0]) || ! array_key_exists('Nama Lengkap', $baris[0])) {
            throw new \RuntimeException('Berkas bukan ekspor tracer: kolom NIM / Nama Lengkap tidak ditemukan.');
        }

        return DB::transaction(function () use ($baris, $namaBerkas, $oleh, $cakupan) {
            $impor = TracerImport::create([
                'nama_berkas' => $namaBerkas,
                'cakupan_per' => $cakupan ?: self::cakupanDariNama($namaBerkas) ?? now()->toDateString(),
                'jumlah_baris' => count($baris),
                'user_id' => $oleh->id,
            ]);

            foreach ($baris as $b) {
                $cocok = $this->pencocok->cocokkan($b);
                $kerja = self::yaTidak($b['Apakah Anda saat ini sedang bekerja?'] ?? null);
                $impor->jawaban()->create([
                    'lulusan_id' => $cocok['lulusan']?->id,
                    'cara_cocok' => $cocok['cara'],
                    'perlu_konfirmasi' => $cocok['perlu_konfirmasi'],
                    'nim_mentah' => $b['NIM'] ?? null,
                    'nama_mentah' => $b['Nama Lengkap'] ?? null,
                    'prodi_mentah' => $b['Asal Program Studi'] ?? null,
                    'tanggal_lulus' => self::tanggal($b['Tanggal Lulus'] ?? null),
                    'ada_jawaban' => trim((string) ($b['Nama Lengkap'] ?? '')) !== '',
                    'bekerja' => $kerja,
                    'jenis_tempat_kerja' => $kerja ? ($b['Jenis tempat kerja'] ?? null) : null,
                    'tgl_kerja_pertama' => $kerja ? self::tanggal($b['Kapan Anda mendapatkan pekerjaan pertama setelah lulus?'] ?? null) : null,
                    'negara_kerja' => $kerja ? ($b['Negara Tempat Bekerja'] ?? null) : null,
                    'lanjut_studi' => self::yaTidak($b['Apakah Anda melanjutkan studi setelah lulus?'] ?? null),
                    'wa' => $b['Nomor HP (WA aktif)'] ?? null,
                    'email' => $b['Email aktif'] ?? null,
                    'data' => TracerJawaban::bungkusData($b),
                ]);
            }

            return $impor;
        });
    }

    /** "Tracer_Poltekkes__09-12-2026.xls" → 2026-12-09 */
    public static function cakupanDariNama(string $nama): ?string
    {
        if (preg_match('/(\d{2})-(\d{2})-(\d{4})/', $nama, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        return null;
    }

    public static function yaTidak(?string $v): ?bool
    {
        return match (strtolower(trim((string) $v))) {
            'ya' => true,
            'tidak' => false,
            default => null,
        };
    }

    public static function tanggal(?string $v): ?string
    {
        $v = trim((string) $v);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y-m-d H:i:s'] as $f) {
            try {
                $d = CarbonImmutable::createFromFormat('!'.$f, $v);
            } catch (\Throwable) {
                continue;
            }
            if ($d && $d->format($f) === $v) {
                return $d->toDateString();
            }
        }

        return null;
    }
}
