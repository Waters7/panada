<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan email (SMTP) & WhatsApp yang diisi super admin di aplikasi.
 * Bila diisi, menimpa nilai .env; bila kosong, .env tetap dipakai.
 */
class PengaturanNotifikasi
{
    public static function terapkan(): void
    {
        // Hanya "ada" yang diingat: sebelum migrasi pertama, tabel dicek ulang pada panggilan berikutnya.
        static $adaTabel = false;
        if (! $adaTabel && ! ($adaTabel = Schema::hasTable('pengaturan'))) {
            return;
        }
        $p = Pengaturan::semua();
        $isi = fn (string $k) => filled($p[$k] ?? null) ? $p[$k] : null;

        if ($isi('mail_host')) {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $p['mail_host'],
                'mail.mailers.smtp.port' => (int) ($isi('mail_port') ?? 587),
                // 465 = SSL langsung (smtps); 587 = STARTTLS (smtp).
                'mail.mailers.smtp.scheme' => ($isi('mail_enkripsi') ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.username' => $isi('mail_username'),
                'mail.mailers.smtp.password' => $isi('mail_password'),
            ]);
        }
        if ($isi('mail_from_address')) {
            config(['mail.from.address' => $p['mail_from_address']]);
        }
        if ($isi('mail_from_name')) {
            config(['mail.from.name' => $p['mail_from_name']]);
        }
        if ($isi('wa_gateway')) {
            config(['panada.wa.gateway' => $p['wa_gateway'], 'panada.wa.token' => $isi('wa_token')]);
        }
    }
}
