<?php

namespace App\Services;

use App\Enums\TahapIjazah;
use App\Models\DraftTampilan;
use App\Models\Lulusan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Kuota tampil draft ijazah (default 2 kali).
 * - Satu tampilan = tombol "Buka Draft" ditekan.
 * - Membuka lagi dengan token sesi yang sama dalam N menit tidak dihitung (sinyal putus, segarkan halaman).
 * - Baris lulusan dikunci agar klik ganda/permintaan bersamaan tidak menambah dua hitungan.
 */
class DraftQuota
{
    public function sisa(Lulusan $l): int
    {
        return max(0, $l->kuota_draft - $l->tampilanDraft()->count());
    }

    public function buka(Lulusan $l, string $token, ?string $ip = null, ?string $userAgent = null): DraftTampilan
    {
        return DB::transaction(function () use ($l, $token, $ip, $userAgent) {
            /** @var Lulusan $kunci */
            $kunci = Lulusan::whereKey($l->getKey())->lockForUpdate()->firstOrFail();

            $terakhir = $kunci->tampilanDraft()->latest('dibuka_at')->first();
            $menit = (int) config('panada.draft.segarkan_menit', 10);

            if ($terakhir && hash_equals($terakhir->token, $token) && $terakhir->dibuka_at->gt(now()->subMinutes($menit))) {
                return $terakhir;
            }

            $ke = $kunci->tampilanDraft()->count() + 1;
            if ($ke > $kunci->kuota_draft) {
                throw new HttpException(403, 'Kesempatan melihat draft sudah habis. Hubungi admin jurusan.');
            }

            $tampil = $kunci->tampilanDraft()->create([
                'ke' => $ke,
                'token' => $token,
                'ip' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
                'dibuka_at' => now(),
            ]);

            $oleh = ['tipe' => 'lulusan', 'id' => $kunci->id, 'nama' => $kunci->nama];
            if ($kunci->tahap === TahapIjazah::Diimpor) {
                $kunci->pindahTahap(TahapIjazah::DraftDibuka, $oleh, "tampilan ke-{$ke}");
            } else {
                $kunci->catat("Draft tampil ke-{$ke}", $oleh);
            }

            return $tampil;
        });
    }

    /** Hanya admin direktorat / super admin. Alasan wajib. */
    public function tambahKuota(Lulusan $l, int $tambahan, string $alasan, array $oleh): void
    {
        $l->increment('kuota_draft', $tambahan);
        $l->catat('Kuota draft ditambah', $oleh, ['tambahan' => $tambahan, 'alasan' => $alasan]);
    }
}
