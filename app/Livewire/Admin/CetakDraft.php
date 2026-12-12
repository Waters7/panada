<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Models\GelombangYudisium;
use App\Models\Prodi;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/** Cetak draft ijazah massal (super admin / admin direktorat): saring gelombang, prodi, status verifikasi; centang lalu cetak. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Cetak Draft')]
class CetakDraft extends KomponenPetugas
{
    public const STATUS = [
        '' => 'Semua',
        'belum' => 'Belum diverifikasi lulusan',
        'dikirim' => 'Sudah diverifikasi, menunggu jurusan',
        'disetujui' => 'Disetujui jurusan / tahap lanjut',
    ];

    #[Url(as: 'gel')]
    public ?int $gelombangId = null;

    #[Url]
    public ?int $prodi = null;

    #[Url]
    public string $status = '';

    #[Url]
    public string $cari = '';

    public function mount(): void
    {
        $this->gelombangId ??= GelombangYudisium::orderByDesc('tanggal_lulus')->value('id');
    }

    public function render()
    {
        $daftar = $this->lulusan()->with('prodi')
            ->where('gelombang_id', $this->gelombangId)
            ->when($this->prodi, fn ($q) => $q->where('prodi_id', $this->prodi))
            ->when($this->status === 'belum', fn ($q) => $q->where('tahap', '<', TahapIjazah::DikirimLulusan->value))
            ->when($this->status === 'dikirim', fn ($q) => $q->where('tahap', TahapIjazah::DikirimLulusan->value))
            ->when($this->status === 'disetujui', fn ($q) => $q->where('tahap', '>=', TahapIjazah::DisetujuiJurusan->value))
            ->when(trim($this->cari) !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', '%'.trim($this->cari).'%')->orWhere('nim', 'like', trim($this->cari).'%')))
            ->get()
            ->sortBy([fn ($a, $b) => $a->prodi->urutan <=> $b->prodi->urutan, fn ($a, $b) => strcmp($a->nama, $b->nama)])->values();

        return view('livewire.admin.cetak-draft', [
            'semuaGelombang' => GelombangYudisium::orderByDesc('tanggal_lulus')->get(),
            'semuaProdi' => Prodi::whereIn('id', $this->lulusan()->where('gelombang_id', $this->gelombangId)->distinct()->pluck('prodi_id'))->orderBy('urutan')->get(),
            'daftar' => $daftar,
        ]);
    }
}
