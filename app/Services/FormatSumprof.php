<?php

namespace App\Services;

use App\Models\GelombangYudisium;
use App\Models\OrganisasiProfesi;
use App\Models\Prodi;

/**
 * Format sumprof milik satu gelombang: rohaniwan per agama, organisasi profesi beserta wakilnya, prodi → OP, dan
 * tanda tangan. Setiap gelombang menyimpan salinannya sendiri sehingga naskah tahun/tahap lama tetap bisa dicetak ulang.
 */
class FormatSumprof
{
    /**
     * Kerangka gelombang yang belum diatur: OP dan prodi dari Data Master, nama rohaniwan & wakil OP kosong.
     *
     * @return array{rohaniwan: array<string, array{nama: ?string, ttd: ?string}>, op: array<string, array{singkatan: string, nama: string, wakil: ?string, ttd: ?string}>, prodi: array<string, array{op: string, judul: ?string, profesi: ?string}>, ttd_direktur: ?string}
     */
    public static function kosong(): array
    {
        return [
            'rohaniwan' => array_fill_keys(array_keys(SumpahNaskahPdf::IKRAR), ['nama' => null, 'ttd' => null]),
            'op' => OrganisasiProfesi::orderBy('singkatan')->get()->mapWithKeys(fn ($o) => ["o{$o->id}" => ['singkatan' => $o->singkatan, 'nama' => $o->nama, 'wakil' => null, 'ttd' => null]])->all(),
            'prodi' => Prodi::whereNotNull('organisasi_profesi_id')->orderBy('urutan')->get()
                ->mapWithKeys(fn ($p) => ["p{$p->id}" => ['op' => "o{$p->organisasi_profesi_id}", 'judul' => $p->sumpah_judul, 'profesi' => $p->sumpah_profesi]])->all(),
            'ttd_direktur' => null,
        ];
    }

    /** Format gelombang ini; OP/prodi yang baru ditambahkan di Data Master sesudahnya ikut tersedia, isian lama tidak berubah. */
    public static function untuk(GelombangYudisium $g): array
    {
        $kosong = self::kosong();
        if (! $f = $g->format_sumpah) {
            return $kosong;
        }

        // Kolom JSON MySQL tidak menjaga urutan kunci: urutan agama dan OP ditetapkan di sini.
        return ['rohaniwan' => array_replace($kosong['rohaniwan'], $f['rohaniwan']),
            'op' => collect($f['op'] + $kosong['op'])->sortBy(fn ($o) => mb_strtoupper($o['singkatan']))->all(),
            'prodi' => $f['prodi'] + $kosong['prodi']] + $f;
    }

    /** Prodi pada format ini: judul, profesi, dan OP saksinya; null bila belum lengkap. */
    public static function prodi(array $format, int $prodiId): ?array
    {
        $p = $format['prodi']["p{$prodiId}"] ?? null;
        $op = $p ? ($format['op'][$p['op'] ?? ''] ?? null) : null;

        return $op && filled($p['profesi'] ?? null) ? ['judul' => $p['judul'] ?: strtoupper($p['profesi']), 'profesi' => $p['profesi'], 'op' => $op] : null;
    }

    /** @return list<int> prodi yang lulusannya bersumpah profesi */
    public static function prodiIds(array $format): array
    {
        return array_map(fn ($k) => (int) substr($k, 1), array_keys(array_filter($format['prodi'], fn ($p) => filled($p['op'] ?? null))));
    }

    /** Berkas tanda tangan masih dipakai gelombang mana pun? (salinan format merujuk berkas yang sama) */
    public static function ttdDipakai(string $path): bool
    {
        return GelombangYudisium::whereNotNull('format_sumpah')->get()->contains(fn ($g) => in_array($path, self::semuaTtd($g->format_sumpah), true));
    }

    /** @return list<string> */
    public static function semuaTtd(array $format): array
    {
        return array_values(array_filter([$format['ttd_direktur'] ?? null, ...array_column($format['rohaniwan'], 'ttd'), ...array_column($format['op'], 'ttd')]));
    }
}
