<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Livewire\Concerns\UrutTabel;
use App\Models\GelombangYudisium;
use App\Models\Prodi;
use App\Models\VerifikasiLulusan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** Daftar kerja verifikasi admin jurusan (Modul 1 · Verifikasi oleh admin jurusan). */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Verifikasi Draft')]
class Verifikasi extends KomponenPetugas
{
    use UrutTabel, WithPagination;

    #[Url]
    public string $status = 'menunggu';

    #[Url]
    public ?int $prodi = null;

    /** Tahun lulus (tahun tanggal_lulus gelombang). */
    #[Url]
    public ?int $tahun = null;

    #[Url(as: 'gel')]
    public ?int $gelombang = null;

    #[Url(as: 'q')]
    public string $cari = '';

    public string $kode = '';

    public function updated($prop): void
    {
        if ($prop === 'tahun' && $this->gelombang
            && ! GelombangYudisium::whereKey($this->gelombang)->when($this->tahun, fn ($q, $t) => $q->whereYear('tanggal_lulus', $t))->exists()) {
            $this->gelombang = null;
        }
        if (in_array($prop, ['status', 'prodi', 'cari', 'tahun', 'gelombang'], true)) {
            $this->resetPage();
        }
    }

    public function bukaKode(): void
    {
        $v = VerifikasiLulusan::where('kode_verifikasi', strtoupper(trim($this->kode)))->first();
        if (! $v || ! $this->lulusan()->whereKey($v->lulusan_id)->exists()) {
            $this->addError('kode', 'Kode verifikasi tidak ditemukan di jurusan Anda.');

            return;
        }
        $this->redirectRoute('admin.lulusan', $v->lulusan_id);
    }

    private function query(string $status)
    {
        $q = $this->lulusan()
            ->when($this->prodi, fn ($q) => $q->where('prodi_id', $this->prodi))
            ->when($this->gelombang, fn ($q) => $q->where('gelombang_id', $this->gelombang))
            ->when($this->tahun, fn ($q) => $q->whereHas('gelombang', fn ($g) => $g->whereYear('tanggal_lulus', $this->tahun)))
            ->cari($this->cari);
        $kembali = fn ($k) => $k->where('keputusan', 'kembalikan');

        return match ($status) {
            'belum' => $q->where('tahap', '<', TahapIjazah::DikirimLulusan->value)->whereDoesntHave('keputusanJurusan', $kembali),
            'menunggu' => $q->where('tahap', TahapIjazah::DikirimLulusan->value),
            'disetujui' => $q->where('tahap', '>=', TahapIjazah::DisetujuiJurusan->value),
            'dikembalikan' => $q->where('tahap', '<', TahapIjazah::DikirimLulusan->value)->whereHas('keputusanJurusan', $kembali),
            default => $q,
        };
    }

    public function render()
    {
        $tab = ['belum' => 'Belum kirim', 'menunggu' => 'Menunggu verifikasi', 'disetujui' => 'Disetujui', 'dikembalikan' => 'Dikembalikan'];

        return view('livewire.admin.verifikasi', [
            'tab' => $tab,
            'jumlah' => collect($tab)->map(fn ($l, $k) => $this->query($k)->count()),
            'daftar' => $this->query($this->status)->with(['prodi', 'gelombang', 'verifikasiTerakhir'])
                ->withCount(['masalah as masalah_terbuka' => fn ($m) => $m->where('status', 'terbuka')])
                ->tap(fn ($q) => $this->terapkanUrut($q, fn ($q) => $q->orderBy('prodi_id')->orderBy('nama')))->paginate(25),
            'semuaTahun' => GelombangYudisium::whereNotNull('tanggal_lulus')->orderByDesc('tanggal_lulus')->pluck('tanggal_lulus')
                ->map(fn ($t) => $t->year)->unique()->values(),
            'semuaGelombang' => GelombangYudisium::when($this->tahun, fn ($q, $t) => $q->whereYear('tanggal_lulus', $t))
                ->orderByDesc('tanggal_lulus')->get(),
            'semuaProdi' => Prodi::when($this->jurusanTerkunci(), fn ($q, $j) => $q->where('jurusan_id', $j))->orderBy('urutan')->get(),
        ]);
    }

    protected function kolomUrut(): array
    {
        return self::urutLulusan();
    }
}
