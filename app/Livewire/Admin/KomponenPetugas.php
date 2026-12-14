<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Models\GelombangYudisium;
use App\Models\Jurusan;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

/** Dasar komponen petugas: pengguna aktif + query lulusan yang sudah dibatasi sesuai peran. */
abstract class KomponenPetugas extends Component
{
    protected function petugas(): User
    {
        /** @var User $u */
        $u = auth('web')->user();

        return $u;
    }

    /** @return Builder<Lulusan> */
    protected function lulusan(): Builder
    {
        return $this->petugas()->batasiLulusan(Lulusan::query());
    }

    /**
     * Pengingat PIN: lulusan belum ada PIN (ijazah belum dicetak) per gelombang, gelombang terlama dulu.
     * "lama" = periode sebelum gelombang terbaru, perlu segera dilengkapi.
     *
     * @return Collection<int, array{gelombang: GelombangYudisium, n: int, lama: bool, prodi: Collection<int, array{nama: string, n: int}>}>
     */
    protected function pengingatPin(): Collection
    {
        $baris = $this->lulusan()->whereNull('pin_hash')->where('tahap', '<', TahapIjazah::Tercetak->value)
            ->selectRaw('gelombang_id, prodi_id, COUNT(*) as n')->groupBy('gelombang_id', 'prodi_id')->get();
        if ($baris->isEmpty()) {
            return collect();
        }

        $terbaru = GelombangYudisium::orderByDesc('tanggal_lulus')->orderByDesc('id')->value('id');
        $gelombang = GelombangYudisium::whereIn('id', $baris->pluck('gelombang_id')->unique())->get()->keyBy('id');
        $prodi = Prodi::whereIn('id', $baris->pluck('prodi_id')->unique())->get(['id', 'nama_singkat', 'kelas', 'urutan'])->keyBy('id');

        return $baris->groupBy('gelombang_id')
            ->map(fn ($rows, $gid) => [
                'gelombang' => $gelombang[$gid],
                'n' => (int) $rows->sum('n'),
                'lama' => (int) $gid !== (int) $terbaru,
                'prodi' => $rows->sortBy(fn ($r) => $prodi[$r->prodi_id]?->urutan)->map(fn ($r) => [
                    'nama' => ($prodi[$r->prodi_id]?->nama_singkat ?? '—').($prodi[$r->prodi_id]?->kelas === 'RPL' ? ' (RPL)' : ''),
                    'n' => (int) $r->n,
                ])->values(),
            ])
            ->sortBy(fn ($g) => [$g['gelombang']->tanggal_lulus?->timestamp ?? 0, $g['gelombang']->id])
            ->values();
    }

    protected function jurusanTerkunci(): ?int
    {
        return $this->petugas()->terbatasJurusan() ? (int) $this->petugas()->jurusan_id : null;
    }

    protected function daftarJurusan()
    {
        $kunci = $this->jurusanTerkunci();

        return Jurusan::query()->when($kunci, fn ($q) => $q->whereKey($kunci))->orderBy('id')->get();
    }
}
