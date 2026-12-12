<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Tanggal berbahasa Indonesia: tampilan, pembacaan teks impor, angka serial Excel, pemisahan TTL. */
final class Tanggal
{
    public const BULAN = [
        'januari', 'februari', 'maret', 'april', 'mei', 'juni',
        'juli', 'agustus', 'september', 'oktober', 'november', 'desember',
    ];

    /** 13 Januari 2004 */
    public static function indo(?\DateTimeInterface $d): string
    {
        if (! $d) {
            return '';
        }

        return $d->format('j').' '.ucfirst(self::BULAN[(int) $d->format('n') - 1]).' '.$d->format('Y');
    }

    public const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /** 2026 → "dua ribu dua puluh enam" (0–999.999). */
    public static function terbilang(int $n): string
    {
        $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $t = match (true) {
            $n < 12 => $satuan[$n],
            $n < 20 => self::terbilang($n - 10).' belas',
            $n < 100 => self::terbilang(intdiv($n, 10)).' puluh '.self::terbilang($n % 10),
            $n < 200 => 'seratus '.self::terbilang($n - 100),
            $n < 1000 => self::terbilang(intdiv($n, 100)).' ratus '.self::terbilang($n % 100),
            $n < 2000 => 'seribu '.self::terbilang($n - 1000),
            default => self::terbilang(intdiv($n, 1000)).' ribu '.self::terbilang($n % 1000),
        };

        return trim(preg_replace('/\s+/', ' ', $t));
    }

    /** "hari Senin, tanggal tujuh bulan Desember tahun dua ribu dua puluh enam" (naskah sumpah). */
    public static function kalimat(\DateTimeInterface $d): string
    {
        return 'hari '.self::HARI[(int) $d->format('w')].', tanggal '.self::terbilang((int) $d->format('j'))
            .' bulan '.ucfirst(self::BULAN[(int) $d->format('n') - 1]).' tahun '.self::terbilang((int) $d->format('Y'));
    }

    /** Angka serial Excel (sistem 1900) → tanggal. 38669 → 2005-11-13. */
    public static function dariSerialExcel(int|string $serial): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4,5}$/', (string) $serial)) {
            return null;
        }

        return CarbonImmutable::create(1899, 12, 30)->addDays((int) $serial);
    }

    /**
     * Saran perbaikan untuk tanggal yang tercetak sebagai angka serial Excel.
     * "38669" → "13 November 2005"; selain angka 5 digit → null.
     */
    public static function saranDariSerial(?string $teks): ?string
    {
        $teks = trim((string) $teks);
        if (! preg_match('/^\d{5}$/', $teks)) {
            return null;
        }
        $d = self::dariSerialExcel($teks);

        return $d && $d->year >= 1940 && $d->year <= (int) date('Y') + 1 ? self::indo($d) : null;
    }

    /**
     * Baca tanggal dari sel impor: "13 Januari 2004", "09 Oktober 2003", "23 oktober 2004",
     * angka serial Excel, objek DateTime, atau "2004-01-13".
     */
    public static function baca(mixed $nilai): ?CarbonImmutable
    {
        if ($nilai instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($nilai)->startOfDay();
        }

        $teks = trim(preg_replace('/\s+/', ' ', (string) $nilai));
        if ($teks === '') {
            return null;
        }

        if ($serial = self::dariSerialExcel($teks)) {
            return $serial;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $teks, $m)) {
            return CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3]);
        }

        if (preg_match('/^(\d{1,2})\s+([a-zA-Z]+)\s+(\d{4})$/u', $teks, $m)) {
            $bulan = array_search(strtolower($m[2]), self::BULAN, true);
            if ($bulan !== false && checkdate($bulan + 1, (int) $m[1], (int) $m[3])) {
                return CarbonImmutable::create((int) $m[3], $bulan + 1, (int) $m[1]);
            }
        }

        return null;
    }

    /**
     * Pisahkan "Tempat, Tanggal Lahir" dari lampiran SK.
     * "Manado, 14 Maret 2004" · "Kotamobagu,17 Mei 2004" · "Manado25 April 2005" · "Pondan, 9 Januari\n2005"
     *
     * @return array{tempat: string, tanggal: ?CarbonImmutable}
     */
    public static function pisahTtl(string $ttl): array
    {
        $ttl = trim(preg_replace('/\s+/', ' ', $ttl));

        if (str_contains($ttl, ',')) {
            [$tempat, $tgl] = array_map('trim', explode(',', $ttl, 2));
        } elseif (preg_match('/^(.*?\D)\s*(\d{1,2}\s+\p{L}+\s+\d{4})$/u', $ttl, $m)) {
            [$tempat, $tgl] = [trim($m[1]), trim($m[2])];
        } else {
            return ['tempat' => $ttl, 'tanggal' => null];
        }

        return ['tempat' => $tempat, 'tanggal' => self::baca($tgl)];
    }
}
