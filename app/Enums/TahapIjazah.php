<?php

namespace App\Enums;

/** Tahap ijazah, berurutan. Nilai integer dipakai untuk perbandingan "minimal tahap X". */
enum TahapIjazah: int
{
    case Diimpor = 0;
    case DraftDibuka = 1;
    case DikirimLulusan = 2;
    case DisetujuiJurusan = 3;
    case SiapCetak = 4;
    case Tercetak = 5;
    case ProsesTtdKajur = 6;
    case ProsesTtdDirektur = 7;
    case SiapDiambil = 8;
    case Diterima = 9;

    public function label(): string
    {
        return match ($this) {
            self::Diimpor => 'Diimpor dari SK',
            self::DraftDibuka => 'Draft dibuka',
            self::DikirimLulusan => 'Dikirim lulusan',
            self::DisetujuiJurusan => 'Disetujui jurusan',
            self::SiapCetak => 'Siap cetak',
            self::Tercetak => 'Tercetak',
            self::ProsesTtdKajur => 'Proses TTD Ketua Jurusan',
            self::ProsesTtdDirektur => 'Proses TTD Direktur',
            self::SiapDiambil => 'Siap diambil',
            self::Diterima => 'Diterima',
        };
    }

    /** Tahap yang boleh dipilih langsung oleh admin direktorat di menu Status Ijazah. */
    public static function bisaDipilihAdmin(): array
    {
        return array_filter(self::cases(), fn (self $t) => $t !== self::Diterima);
    }

    public function minimal(self $lain): bool
    {
        return $this->value >= $lain->value;
    }
}
