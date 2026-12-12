<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $guarded = [];

    /** Kunci yang nilainya rahasia: disimpan terenkripsi (APP_KEY) dan tidak pernah ditampilkan kembali. */
    public const RAHASIA = ['mail_password', 'wa_token'];

    private const CACHE = 'pengaturan.semua';

    /** @return array<string, string|null> semua nilai (rahasia sudah didekripsi) */
    public static function semua(): array
    {
        return Cache::rememberForever(self::CACHE, function () {
            $hasil = [];
            foreach (static::query()->get(['kunci', 'nilai']) as $p) {
                $hasil[$p->kunci] = in_array($p->kunci, self::RAHASIA, true) && $p->nilai !== null
                    ? Crypt::decryptString($p->nilai)
                    : $p->nilai;
            }

            return $hasil;
        });
    }

    public static function ambil(string $kunci, ?string $bawaan = null): ?string
    {
        return static::semua()[$kunci] ?? $bawaan;
    }

    public static function simpan(string $kunci, ?string $nilai, ?int $oleh = null): void
    {
        $nilai = $nilai === '' ? null : $nilai;
        if ($nilai !== null && in_array($kunci, self::RAHASIA, true)) {
            $nilai = Crypt::encryptString($nilai);
        }
        static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai, 'diubah_oleh' => $oleh]);
        Cache::forget(self::CACHE);
    }

    public static function terisi(string $kunci): bool
    {
        return filled(static::ambil($kunci));
    }
}
