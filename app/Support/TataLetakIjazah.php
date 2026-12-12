<?php

namespace App\Support;

/**
 * Tata letak ijazah A4 lanskap (297 × 210 mm) dari docs/FORMAT-CETAK.md bagian 1.
 * Satu sumber posisi untuk gambar draft (GD) dan PDF cetak (mPDF), sehingga pratinjau = hasil cetak.
 * x = sumbu tengah (rata tengah) atau tepi kanan (rata kanan), y = garis dasar, satuan mm.
 */
final class TataLetakIjazah
{
    public const LEBAR = 297;

    public const TINGGI = 210;

    public const SUMBU = 169;

    /** Kotak pas foto 30 × 40 mm. */
    public const FOTO = ['x1' => 149.5, 'y1' => 153.5, 'x2' => 179.5, 'y2' => 193.5];

    /**
     * @param  array<string, string|null>  $d  hasil IjazahMerge::data()
     * @return list<array{teks: string, x: float, y: float, pt: float, gaya: string, rata: string}>
     */
    public static function unsur(array $d, bool $draft = false): array
    {
        $pin = filled($d['PIN'] ?? null) ? $d['PIN'] : '(belum terbit)';
        $s = self::SUMBU;

        $u = [
            ['Nomor Ijazah Nasional: '.$pin, self::LEBAR - 11, 12, 10, 'regular', 'kanan'],
            ['Nomor Pokok Perguruan Tinggi : '.($d['KODE_PT'] ?? ''), $s, 47.5, 10, 'regular', 'tengah'],
            ['Nomor Pokok Program Studi : '.($d['KODE_PRODI'] ?? '—'), $s, 52, 10, 'regular', 'tengah'],
            ['Memberikan Ijazah kepada :', $s, 63, 12, 'regular', 'tengah'],
            [(string) ($d['NAMA'] ?? ''), $s, 73, 24, 'semibold', 'tengah'],
            ['NIM : '.($d['NIM'] ?? ''), $s, 81, 16, 'regular', 'tengah'],
            ['Lahir di '.($d['TEMPAT_LAHIR'] ?: '…').' tanggal '.($d['TGL_LAHIR'] ?: '…'), $s, 93, 12, 'regular', 'tengah'],
            ['telah menyelesaikan pendidikan dan dinyatakan lulus pada tanggal '.($d['TGL_LULUS'] ?: '…').' pada', $s, 99, 12, 'regular', 'tengah'],
            [(string) ($d['PRODI_RESMI'] ?? ''), $s, 107, 19, 'semibold', 'tengah'],
            ['dan kepadanya diberikan gelar', $s, 113.5, 12, 'regular', 'tengah'],
            [(string) ($d['GELAR'] ?? ''), $s, 125, 18, 'semibold', 'tengah'],
            ['beserta segala hak, wewenang dan kewajiban yang melekat pada gelar tersebut.', $s, 135.5, 12, 'regular', 'tengah'],
            ['Direktur', 98, 161, 12, 'regular', 'tengah'],
            [(string) ($d['NAMA_DIREKTUR'] ?? ''), 98, 192.5, 12, 'bold', 'tengah'],
            ['NIP. '.($d['NIP_DIREKTUR'] ?? ''), 98, 197.5, 12, 'regular', 'tengah'],
            [($d['KOTA'] ?? 'Manado').', '.($d['TGL_IJAZAH'] ?: '…'), 238, 156, 12, 'regular', 'tengah'],
            [(string) ($d['JABATAN_KANAN'] ?? ''), 238, 161, 12, 'regular', 'tengah'],
            [(string) ($d['NAMA_KANAN'] ?? ''), 238, 192.5, 12, 'bold', 'tengah'],
            ['NIP. '.($d['NIP_KANAN'] ?? ''), 238, 197.5, 12, 'regular', 'tengah'],
        ];

        if ($draft) {
            $u[] = ['Politeknik Kesehatan Kementerian Kesehatan Manado', $s, 41, 20, 'judul', 'tengah'];
        }

        return array_map(fn ($r) => array_combine(['teks', 'x', 'y', 'pt', 'gaya', 'rata'], $r), $u);
    }
}
