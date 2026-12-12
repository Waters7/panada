<?php

namespace App\Enums;

/** Tahap perbaikan ijazah (SPEC Modul 7), berurutan. */
enum TahapPerbaikan: int
{
    case Diajukan = 0;
    case Dicetak = 1;
    case ProsesTtdKajur = 2;
    case ProsesTtdDirektur = 3;
    case SiapDiambil = 4;
    case Diserahkan = 5;

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Dicetak => 'Dicetak',
            self::ProsesTtdKajur => 'Proses TTD Ketua Jurusan',
            self::ProsesTtdDirektur => 'Proses TTD Direktur',
            self::SiapDiambil => 'Siap diambil',
            self::Diserahkan => 'Diserahkan',
        };
    }

    public function berikutnya(): ?self
    {
        return self::tryFrom($this->value + 1);
    }

    public function selesai(): bool
    {
        return $this === self::Diserahkan;
    }
}
