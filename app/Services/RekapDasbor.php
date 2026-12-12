<?php

namespace App\Services;

use App\Enums\TahapIjazah;
use App\Models\CetakIjazah;
use App\Models\Lulusan;
use App\Models\MasalahIjazah;
use App\Models\PerbaikanIjazah;
use App\Models\Prodi;
use App\Models\TandaTerimaIjazah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Angka dasbor monitoring (SPEC Modul 6). Satu sumber untuk layar dasbor dan ekspor Excel,
 * dihitung dari query lulusan yang sudah difilter (tahun, gelombang, jurusan, prodi, hak akses).
 */
class RekapDasbor
{
    /** @param  Builder<Lulusan>  $dasar */
    public function hitung(Builder $dasar): array
    {
        $ids = (clone $dasar)->pluck('lulusan.id');
        $per = Lulusan::whereIn('id', $ids)->selectRaw('tahap, count(*) as n')->groupBy('tahap')->pluck('n', 'tahap');
        $minimal = fn (TahapIjazah $t) => (int) $per->filter(fn ($n, $k) => $k >= $t->value)->sum();
        $total = (int) $per->sum();
        $bermasalah = Lulusan::whereIn('id', $ids)->whereHas('masalah', fn ($m) => $m->where('status', 'terbuka'))->count();

        return [
            'total' => $total,
            'kartu' => [
                ['kunci' => 'total', 'label' => 'Total lulusan', 'n' => $total, 'gaya' => 'navy'],
                ['kunci' => 'verifikasi', 'label' => 'Sudah verifikasi draft', 'n' => $minimal(TahapIjazah::DikirimLulusan), 'gaya' => null],
                ['kunci' => 'disetujui', 'label' => 'Disetujui jurusan', 'n' => $minimal(TahapIjazah::DisetujuiJurusan), 'gaya' => null],
                ['kunci' => 'pin', 'label' => 'PIN terisi', 'n' => Lulusan::whereIn('id', $ids)->whereNotNull('pin_hash')->count(), 'gaya' => null],
                ['kunci' => 'tercetak', 'label' => 'Tercetak', 'n' => $minimal(TahapIjazah::Tercetak), 'gaya' => null],
                ['kunci' => 'diterima', 'label' => 'Sudah diterima', 'n' => $minimal(TahapIjazah::Diterima), 'gaya' => null],
                ['kunci' => 'perbaikan', 'label' => 'Perbaikan berjalan', 'n' => PerbaikanIjazah::berjalan()->whereIn('lulusan_id', $ids)->count(), 'gaya' => null],
                ['kunci' => 'bermasalah', 'label' => 'Bermasalah', 'n' => $bermasalah, 'gaya' => 'warn'],
            ],
            'sebaran' => collect(TahapIjazah::cases())->map(fn ($t) => [$t, (int) ($per[$t->value] ?? 0)]),
            'rekapProdi' => $this->perProdi($ids),
            'masalah' => MasalahIjazah::with('lulusan.prodi')->where('status', 'terbuka')
                ->whereIn('lulusan_id', $ids)->oldest()->take(8)->get(),
            'belumBukaLewatBatas' => Lulusan::with('prodi', 'gelombang')->whereIn('id', $ids)
                ->where('tahap', TahapIjazah::Diimpor->value)
                ->whereHas('gelombang', fn ($g) => $g->whereNotNull('batas_verifikasi')->whereDate('batas_verifikasi', '<', today()))
                ->orderBy('nama')->get(),
            'belumDiambil' => $this->belumDiambil($ids),
            'tren' => $this->tren($ids),
        ];
    }

    /** @param  Collection<int, int>  $ids */
    private function perProdi(Collection $ids): Collection
    {
        $hari = TandaTerimaIjazah::query()
            ->join('lulusan', 'lulusan.id', '=', 'tanda_terima_ijazah.lulusan_id')
            ->join('gelombang_yudisium as g', 'g.id', '=', 'lulusan.gelombang_id')
            ->whereIn('lulusan.id', $ids)
            ->get(['lulusan.prodi_id', 'tanda_terima_ijazah.diterima_at', 'g.tanggal_lulus'])
            ->groupBy('prodi_id')
            ->map(fn ($rows) => round($rows->avg(fn ($r) => max(0, (int) Carbon::parse($r->tanggal_lulus)->diffInDays($r->diterima_at))), 1));

        return Prodi::with('jurusan')->orderBy('urutan')->get()->map(function (Prodi $p) use ($ids, $hari) {
            $q = fn () => Lulusan::whereIn('id', $ids)->where('prodi_id', $p->id);
            $n = $q()->count();

            return [
                'p' => $p, 'n' => $n,
                'kirim' => $q()->where('tahap', '>=', TahapIjazah::DikirimLulusan->value)->count(),
                'setuju' => $q()->where('tahap', '>=', TahapIjazah::DisetujuiJurusan->value)->count(),
                'pin' => $q()->whereNotNull('pin_hash')->count(),
                'cetak' => $q()->where('tahap', '>=', TahapIjazah::Tercetak->value)->count(),
                'terima' => $q()->where('tahap', '>=', TahapIjazah::Diterima->value)->count(),
                'masalah' => $q()->whereHas('masalah', fn ($m) => $m->where('status', 'terbuka'))->count(),
                'rata_hari' => $hari[$p->id] ?? null,
            ];
        })->filter(fn ($r) => $r['n'] > 0)->values();
    }

    /** Ijazah tercetak tetapi belum diterima lebih dari N hari (dihitung dari cetakan terakhir). */
    private function belumDiambil(Collection $ids): Collection
    {
        $batas = now()->subDays((int) config('panada.dasbor.belum_diambil_hari', 30));

        return Lulusan::with('prodi')->whereIn('id', $ids)
            ->whereBetween('tahap', [TahapIjazah::Tercetak->value, TahapIjazah::SiapDiambil->value])
            ->select('lulusan.*')
            ->addSelect(['terakhir_cetak' => $this->cetakTerakhir()])
            ->where($this->cetakTerakhir(), '<', $batas)
            ->orderBy('terakhir_cetak')->get();
    }

    private function cetakTerakhir(): Builder
    {
        return CetakIjazah::selectRaw('max(dicetak_at)')->whereColumn('cetak_ijazah.lulusan_id', 'lulusan.id');
    }

    /** Jumlah ijazah tercetak (cetakan pertama) dan diterima per minggu, 8 minggu terakhir. */
    private function tren(Collection $ids): Collection
    {
        $mulai = now()->startOfWeek()->subWeeks(7);
        $cetak = CetakIjazah::whereIn('lulusan_id', $ids)->where('cetakan_ke', 1)->where('dicetak_at', '>=', $mulai)->pluck('dicetak_at');
        $terima = TandaTerimaIjazah::whereIn('lulusan_id', $ids)->where('diterima_at', '>=', $mulai)->pluck('diterima_at');

        return collect(range(0, 7))->map(function ($i) use ($mulai, $cetak, $terima) {
            $awal = $mulai->copy()->addWeeks($i);
            $akhir = $awal->copy()->addWeek();
            $dalam = fn ($t) => $t >= $awal && $t < $akhir;

            return [
                'minggu' => $awal,
                'cetak' => $cetak->filter($dalam)->count(),
                'terima' => $terima->filter($dalam)->count(),
            ];
        });
    }
}
