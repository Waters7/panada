<?php

namespace App\Services;

use App\Enums\TahapPerbaikan;
use App\Models\Lulusan;
use App\Models\PerbaikanIjazah;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Pengajuan dan tahap perbaikan ijazah; setiap langkah tercatat di riwayat proses lulusan. */
class PerbaikanService
{
    /**
     * @param  array{pin_baru: string, dasar: string, baris: list<array{komponen: string, tertulis: string, seharusnya: string}>}  $data
     */
    public function ajukan(Lulusan $l, array $data, User $oleh): PerbaikanIjazah
    {
        return DB::transaction(function () use ($l, $data, $oleh) {
            $p = $l->perbaikan()->create([
                'pin_lama' => $l->pin,
                'pin_baru' => $data['pin_baru'],
                'dasar' => $data['dasar'],
                'baris' => array_values(array_map(fn ($b) => [
                    'komponen' => $b['komponen'],
                    'tertulis' => trim($b['tertulis']),
                    'seharusnya' => trim($b['seharusnya']),
                ], $data['baris'])),
                'tahap' => TahapPerbaikan::Diajukan,
                'diajukan_oleh' => $oleh->id,
            ]);

            $l->catat('Perbaikan ijazah diajukan', $oleh->pelaku(), [
                'dasar' => $p->dasar,
                'komponen' => implode(', ', array_map(fn ($b) => PerbaikanIjazah::KOMPONEN[$b['komponen']][0] ?? $b['komponen'], $p->baris)),
                'pin_baru' => '••••'.substr((string) $p->pin_baru, -4),
            ]);

            return $p;
        });
    }

    public function naikTahap(PerbaikanIjazah $p, User $oleh, ?string $keterangan = null): TahapPerbaikan
    {
        $ke = $p->tahap->berikutnya();
        abort_unless($ke, 409, 'Perbaikan sudah diserahkan.');

        $p->update(['tahap' => $ke]);
        $p->lulusan->catat('Perbaikan ijazah: '.$ke->label(), $oleh->pelaku(), array_filter(['keterangan' => $keterangan]) ?: null);

        return $ke;
    }
}
