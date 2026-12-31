<?php

namespace App\Models;

/** Kiriman tracer dari halaman tanpa login (/isi-tracer). Satu NIM bisa punya beberapa kiriman; yang terbaru dipakai. */
class TracerKiriman extends TracerManual
{
    protected $table = 'tracer_kiriman';

    /** Pengaturan: terisi = halaman isian tanpa login ditutup. */
    public const KUNCI_TUTUP = 'tracer_publik_tutup';

    public static function dibuka(): bool
    {
        return ! Pengaturan::terisi(self::KUNCI_TUTUP);
    }
}
