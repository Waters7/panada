<?php

namespace App\Support;

use App\Models\GelombangYudisium;
use App\Models\Pengaturan;
use Illuminate\Support\Facades\DB;

/**
 * Tahun kelulusan yang sedang dikerjakan: pilihan bawaan halaman petugas dan angka di beranda.
 * Diatur di Data → Tahun Data, supaya wadah tahun berikutnya bisa disiapkan tanpa memindahkan tampilan.
 * Tahun lain tetap bisa dibuka lewat pilihan tahun/gelombang di setiap halaman.
 */
class TahunAktif
{
    public const KUNCI = 'tahun_aktif';

    public static function ambil(): int
    {
        return (int) (Pengaturan::ambil(self::KUNCI)
            ?: GelombangYudisium::where('tanggal_sementara', false)->max(DB::raw('YEAR(tanggal_lulus)'))
            ?: GelombangYudisium::max(DB::raw('YEAR(tanggal_lulus)'))
            ?: now()->year);
    }

    /** Gelombang terbaru pada tahun aktif; bila tahun itu belum punya gelombang, gelombang terbaru yang ada. */
    public static function gelombangId(): ?int
    {
        return GelombangYudisium::whereYear('tanggal_lulus', self::ambil())->orderByDesc('tanggal_lulus')->orderByDesc('id')->value('id')
            ?? GelombangYudisium::orderByDesc('tanggal_lulus')->orderByDesc('id')->value('id');
    }
}
