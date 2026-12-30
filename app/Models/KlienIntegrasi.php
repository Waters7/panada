<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Aplikasi lain yang memakai API PANADA. Token disimpan sebagai hash. */
class KlienIntegrasi extends Model
{
    public const IZIN = [
        'prodi.baca' => 'Prodi dan jurusan',
        'gelombang.baca' => 'Gelombang yudisium, SK, dan tanggalnya',
        'agenda.baca' => 'Agenda yudisium, sumpah profesi, dan wisuda (untuk TINUTUAN)',
        'lulusan.baca' => 'Lulusan dan tahap ijazah (tanpa NIK, PIN, tanggal lahir, kontak)',
        'organisasi.tulis' => 'Mengirim riwayat organisasi lulusan (untuk BRUDEL)',
    ];

    protected $table = 'klien_integrasi';

    protected $guarded = ['id'];

    protected $hidden = ['token_hash'];

    protected $casts = ['izin' => 'array', 'alamat_ip' => 'array', 'aktif' => 'boolean', 'kedaluwarsa_at' => 'date', 'terakhir_dipakai_at' => 'datetime'];

    public static function cariToken(string $token): ?self
    {
        return static::where('token_hash', hash('sha256', $token))->first();
    }

    /** Pasang token baru (token lama langsung mati). Kembaliannya satu-satunya kesempatan melihat token asli. */
    public function tokenBaru(): string
    {
        $token = 'pnd_'.Str::random(48);
        $this->token_hash = hash('sha256', $token);
        $this->token_awal = substr($token, 0, 10);

        return $token;
    }

    public function berlaku(): bool
    {
        return $this->aktif && (! $this->kedaluwarsa_at || $this->kedaluwarsa_at->gte(today()));
    }
}
