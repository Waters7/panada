<?php

namespace App\Enums;

/** Tahap naskah sumpah/janji profesi per gelombang, berurutan. */
enum TahapSumprof: int
{
    case Pembuatan = 0;
    case Penandatanganan = 1;
    case Cetak = 2;
    case DapatDiambil = 3;

    public function label(): string
    {
        return match ($this) {
            self::Pembuatan => 'Pembuatan',
            self::Penandatanganan => 'Penandatanganan',
            self::Cetak => 'Cetak',
            self::DapatDiambil => 'Dapat diambil',
        };
    }
}
