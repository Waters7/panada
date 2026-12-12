<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Kirim pesan WA lewat gateway HTTP (bergaya Fonnte/Wablas): POST {PANADA_WA_GATEWAY}
 * dengan header Authorization: {PANADA_WA_TOKEN}, field `target` dan `message`.
 */
class WaGateway
{
    public static function aktif(): bool
    {
        return (bool) config('panada.wa.gateway');
    }

    public function kirim(string $nomor, string $pesan): void
    {
        $wa = Kontak::wa($nomor);
        throw_unless($wa, \InvalidArgumentException::class, 'Nomor WA tidak valid.');
        throw_unless(self::aktif(), \RuntimeException::class, 'Gateway WA belum diatur (PANADA_WA_GATEWAY).');

        $r = Http::withHeaders(['Authorization' => (string) config('panada.wa.token')])
            ->asForm()->timeout(20)->retry(2, 2000, throw: false)
            ->post(config('panada.wa.gateway'), ['target' => $wa, 'message' => $pesan]);
        $r->throw();

        // Sebagian gateway membalas 200 dengan {"status": false, "reason": "..."}.
        if ($r->json('status') === false) {
            throw new \RuntimeException('Gateway menolak: '.($r->json('reason') ?? $r->json('message') ?? 'tanpa alasan'));
        }
    }
}
