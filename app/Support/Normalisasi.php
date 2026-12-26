<?php

namespace App\Support;

/** Merapikan nilai dari berkas impor. Setiap metode mengembalikan null bila nilai tidak bisa dipakai. */
final class Normalisasi
{
    public static function jk(mixed $v): ?string
    {
        $v = strtolower(trim((string) $v));

        return match (true) {
            in_array($v, ['p', 'perempuan', 'wanita'], true) => 'P',
            in_array($v, ['l', 'laki-laki', 'laki laki', 'pria'], true) => 'L',
            default => null,
        };
    }

    public static function agama(mixed $v): ?string
    {
        $v = strtolower(trim((string) $v));

        return match (true) {
            $v === 'islam' => 'Islam',
            in_array($v, ['kristen', 'protestan', 'kristen protestan'], true) => 'Kristen',
            in_array($v, ['katolik', 'katholik', 'kristen katolik'], true) => 'Katolik',
            $v === 'hindu' => 'Hindu',
            in_array($v, ['buddha', 'budha'], true) => 'Buddha',
            in_array($v, ['konghucu', 'khonghucu'], true) => 'Konghucu',
            default => null,
        };
    }

    /** "3,95" → 3.95 ; 3.8859649 → 3.89 */
    public static function ipk(mixed $v): ?float
    {
        $s = str_replace(',', '.', trim((string) $v));
        if (! is_numeric($s)) {
            return null;
        }
        $f = round((float) $s, 2);

        return ($f >= 0 && $f <= 4) ? $f : null;
    }

    /** Buang spasi, titik, dan ".0" dari angka Excel. */
    public static function nim(mixed $v): string
    {
        $s = trim((string) $v);
        $s = preg_replace('/\.0+$/', '', $s);

        return preg_replace('/\D/', '', $s);
    }

    /** Tahun angkatan = digit ke-8 dan ke-9 NIM 12 digit (711430122003 → 2022). Null bila NIM tidak sesuai format. */
    public static function angkatan(mixed $nim): ?int
    {
        $n = self::nim($nim);
        $tahun = 2000 + (int) substr($n, 7, 2);

        return strlen($n) === 12 && $tahun <= (int) date('Y') ? $tahun : null;
    }

    /** "Belum ada PIN", "-", kosong → null. Angka 21 digit dipertahankan apa adanya. */
    public static function pin(mixed $v): ?string
    {
        $s = preg_replace('/\s/', '', (string) $v);

        return preg_match('/^\d+$/', $s) ? $s : null;
    }

    /** NIK harus 16 digit. Mengembalikan null bila bukan (termasuk kolom bergeser berisi L/P). */
    public static function nik(mixed $v): ?string
    {
        $s = preg_replace('/\.0+$/', '', trim((string) $v));
        $s = preg_replace('/\D/', '', $s);

        return strlen($s) === 16 ? $s : null;
    }

    /** True bila sel NIK justru berisi jenis kelamin → tanda kolom bergeser. */
    public static function kolomNikBergeser(mixed $v): bool
    {
        return self::jk($v) !== null;
    }

    /** 0812 3456 7890 / +62 812… → 6281234567890 */
    public static function wa(mixed $v): ?string
    {
        $d = preg_replace('/\D/', '', (string) $v);
        if (str_starts_with($d, '0')) {
            $d = '62'.substr($d, 1);
        }

        return preg_match('/^628\d{7,11}$/', $d) ? $d : null;
    }

    /** Saran perbaikan domain email yang salah ketik, mis. gamil.com → gmail.com. */
    public static function saranEmail(string $email): ?string
    {
        $bagian = explode('@', strtolower(trim($email)));
        if (count($bagian) !== 2) {
            return null;
        }
        $typo = config('panada.typo_email', []);

        return isset($typo[$bagian[1]]) ? $bagian[0].'@'.$typo[$bagian[1]] : null;
    }
}
