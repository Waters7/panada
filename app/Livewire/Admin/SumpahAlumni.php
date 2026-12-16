<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\Prodi;
use App\Services\SumpahNaskahPdf;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/** Sumpah Profesi → Alumni: lulusan prodi bersumpah per tahun & gelombang, cetak naskah resmi. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Sumpah Profesi')]
class SumpahAlumni extends KomponenPetugas
{
    #[Url]
    public ?int $tahun = null;

    #[Url(as: 'gel')]
    public ?int $gelombangId = null;

    #[Url]
    public ?int $prodi = null;

    #[Url]
    public string $agama = '';

    #[Url]
    public string $cari = '';

    public function mount(): void
    {
        $terbaru = GelombangYudisium::orderByDesc('tanggal_lulus')->first();
        $this->tahun ??= $terbaru ? (int) $terbaru->tanggal_lulus->format('Y') : (int) now()->format('Y');
        $this->pilihGelombangBawaan();
    }

    public function updatedTahun(): void
    {
        $this->gelombangId = null;
        $this->pilihGelombangBawaan();
    }

    private function pilihGelombangBawaan(): void
    {
        $ada = GelombangYudisium::whereYear('tanggal_lulus', $this->tahun)->orderByDesc('tanggal_lulus')->pluck('id');
        if (! $this->gelombangId || ! $ada->contains($this->gelombangId)) {
            $this->gelombangId = $ada->first();
        }
    }

    public function render(SumpahNaskahPdf $naskah)
    {
        $gelombang = GelombangYudisium::whereYear('tanggal_lulus', $this->tahun)->orderBy('tanggal_lulus')->get();
        $g = $gelombang->firstWhere('id', $this->gelombangId);
        $k = $g ? SumpahNaskahPdf::konteksGelombang($g) : null;
        $kd = $g ? SumpahNaskahPdf::konteksGelombang($g, true) : null;
        $semua = $g ? $naskah->lulusanGelombang($g) : collect();
        $daftar = $semua
            ->when($this->prodi, fn ($c) => $c->where('prodi_id', $this->prodi))
            ->when($this->agama !== '', fn ($c) => $c->filter(fn ($l) => SumpahNaskahPdf::agama($l->agama) === $this->agama))
            ->when(trim($this->cari) !== '', fn ($c) => $c->filter(fn ($l) => str_contains(mb_strtolower($l->nama), mb_strtolower(trim($this->cari))) || str_contains($l->nim, trim($this->cari))))
            ->values();

        return view('livewire.admin.sumpah-alumni', [
            'daftarTahun' => GelombangYudisium::selectRaw('distinct YEAR(tanggal_lulus) as t')->orderByDesc('t')->pluck('t'),
            'gelombang' => $gelombang,
            'g' => $g,
            'konteks' => $k,
            'daftar' => $daftar,
            'kendala' => $k ? $daftar->mapWithKeys(fn ($l) => [$l->id => SumpahNaskahPdf::kendalaLulusan($l, $k)]) : collect(),
            'bisaDraf' => $kd ? $semua->filter(fn ($l) => SumpahNaskahPdf::kendalaLulusan($l, $kd) === null)->pluck('id')->flip() : collect(),
            'jumlahSiap' => $k ? $semua->filter(fn ($l) => SumpahNaskahPdf::kendalaLulusan($l, $k) === null)->count() : 0,
            'jumlahSemua' => $semua->count(),
            'semuaProdi' => Prodi::whereIn('id', $semua->pluck('prodi_id')->unique())->orderBy('urutan')->get(),
            'semuaAgama' => $semua->map(fn ($l) => SumpahNaskahPdf::agama($l->agama))->filter()->unique()->sort()->values(),
        ]);
    }
}
