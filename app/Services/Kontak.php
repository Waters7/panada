<?php

namespace App\Services;

/** Pemeriksaan & perapian kontak lulusan untuk pengingat tracer. */
class Kontak
{
    public static function emailValid(?string $email): bool
    {
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return ! array_key_exists(strtolower(substr(strrchr($email, '@'), 1)), config('panada.typo_email'));
    }

    /** "0812-0252 0161" → "6281202520161"; null bila bukan nomor HP Indonesia. */
    public static function wa(?string $nomor): ?string
    {
        $d = preg_replace('/[\s\-().]/', '', (string) $nomor);
        if (! preg_match('/^\+?\d+$/', $d)) {
            return null;
        }
        $d = ltrim($d, '+');
        $d = match (true) {
            str_starts_with($d, '08') => '62'.substr($d, 1),
            str_starts_with($d, '8') => '62'.$d,
            default => $d,
        };

        return preg_match('/^628\d{7,11}$/', $d) ? $d : null;
    }

    public static function waValid(?string $nomor): bool
    {
        return self::wa($nomor) !== null;
    }
}
