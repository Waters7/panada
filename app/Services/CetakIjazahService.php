<?php

namespace App\Services;

use App\Enums\TahapIjazah;
use App\Models\CetakBatch;
use App\Models\Lulusan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cetak ijazah massal di blanko untuk lulusan yang verifikasinya sudah disetujui jurusan.
 * Cetak pertama hanya yang siap cetak (aturan 4); cetak ulang wajib alasan, cetakan ke-3 dst. hanya super admin.
 */
class CetakIjazahService
{
    public const MAKS = 200;

    public function __construct(private IjazahMerge $merge) {}

    /** Sudah disetujui jurusan dan belum pernah dicetak. */
    public static function belumDicetak(Builder $q): Builder
    {
        return $q->whereBetween('tahap', [TahapIjazah::DisetujuiJurusan->value, TahapIjazah::SiapCetak->value])->whereDoesntHave('cetak');
    }

    /** Sudah dicetak dan belum diserahkan (setelah diterima, gunakan Perbaikan Ijazah). */
    public static function sudahDicetak(Builder $q): Builder
    {
        return $q->whereBetween('tahap', [TahapIjazah::DisetujuiJurusan->value, TahapIjazah::SiapDiambil->value])->whereHas('cetak');
    }

    /** Urutan tumpukan blanko: prodi lalu NIM. */
    public static function urutkan(Collection $daftar): Collection
    {
        return $daftar->sortBy([fn ($a, $b) => $a->prodi->urutan <=> $b->prodi->urutan, fn ($a, $b) => strcmp($a->nim, $b->nim)])->values();
    }

    /**
     * Alasan tidak boleh dicetak dari menu ini; kosong = boleh.
     *
     * @return list<string>
     */
    public function alasan(Lulusan $l, User $u): array
    {
        $alasan = $this->merge->kekurangan($l);
        if ($l->cetak->count() >= 2 && ! $u->hasRole('super_admin')) {
            $alasan[] = 'Cetakan ke-'.($l->cetak->count() + 1).' hanya oleh super admin';
        }

        return $alasan;
    }

    /**
     * Catat satu batch cetak. Baris dikunci agar dua petugas tidak mencetak lulusan yang sama bersamaan.
     *
     * @param  list<int>  $ids
     * @return CetakBatch|null null bila tidak ada yang boleh dicetak
     */
    public function catat(array $ids, User $u, bool $ulang, ?string $alasanUlang, ?int $printerId): ?CetakBatch
    {
        return DB::transaction(function () use ($ids, $u, $ulang, $alasanUlang, $printerId) {
            $q = $u->batasiLulusan(Lulusan::query())->whereIn('id', $ids);
            $daftar = ($ulang ? self::sudahDicetak($q) : self::belumDicetak($q))
                ->lockForUpdate()->with('prodi.jurusan', 'gelombang', 'cetak')->get()
                ->filter(fn (Lulusan $l) => $this->alasan($l, $u) === []);
            if ($daftar->isEmpty()) {
                return null;
            }

            $gel = $daftar->pluck('gelombang_id')->unique();
            $prodi = $daftar->pluck('prodi_id')->unique();
            $batch = CetakBatch::create([
                'gelombang_id' => $gel->count() === 1 ? $gel->first() : null,
                'prodi_id' => $prodi->count() === 1 ? $prodi->first() : null,
                'profil_printer_id' => $printerId, 'user_id' => $u->id,
            ]);

            foreach (self::urutkan($daftar) as $l) {
                $ke = $l->cetak->count() + 1;
                $l->cetak()->create([
                    'cetak_batch_id' => $batch->id, 'cetakan_ke' => $ke, 'alasan_ulang' => $ulang ? $alasanUlang : null,
                    'disetujui_oleh' => $ke > 2 ? $u->id : null, 'user_id' => $u->id, 'dicetak_at' => now(),
                ]);
                $l->catat($ulang ? 'Dicetak ulang' : 'Dicetak', $u->pelaku(), array_filter([
                    'batch' => $batch->id, 'cetakan_ke' => $ke, 'alasan' => $ulang ? $alasanUlang : null,
                ]));
                if (! $l->tahap->minimal(TahapIjazah::Tercetak)) {
                    $l->pindahTahap(TahapIjazah::Tercetak, $u->pelaku(), 'Cetak ijazah, batch '.$batch->id);
                }
            }

            return $batch;
        });
    }
}
