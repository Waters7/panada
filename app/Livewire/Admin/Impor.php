<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\ImporYudisium;
use App\Services\YudisiumImporter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

/** Impor data yudisium / Excel ijazah Gelombang 1 dengan laporan baris bermasalah (M1). */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Impor Yudisium')]
class Impor extends KomponenPetugas
{
    use WithFileUploads;

    public ?int $gelombangId = null;

    public $berkas;

    #[Url]
    public ?int $lihat = null;

    public function mount(): void
    {
        $this->gelombangId = GelombangYudisium::latest('tanggal_lulus')->value('id');
    }

    public function impor(YudisiumImporter $importer): void
    {
        $this->validate([
            'gelombangId' => 'required|exists:gelombang_yudisium,id',
            'berkas' => 'required|file|mimes:xlsx,xls|max:10240',
        ], [
            'gelombangId.required' => 'Pilih gelombang yudisium.',
            'berkas.required' => 'Pilih berkas Excel.',
            'berkas.mimes' => 'Berkas harus .xlsx atau .xls.',
        ]);

        // Berkas asli disimpan di folder privat yang tidak di-commit (storage/app/private/import/).
        $nama = $this->berkas->getClientOriginalName();
        $path = $this->berkas->storeAs('import', now()->format('YmdHis').'-'.preg_replace('/[^\w.\-]/', '_', $nama), 'local');

        $laporan = $importer->impor(storage_path('app/private/'.$path), $nama, GelombangYudisium::findOrFail($this->gelombangId), $this->petugas());
        $this->reset('berkas');
        $this->lihat = $laporan->id;
    }

    public function render()
    {
        $riwayat = ImporYudisium::with('gelombang', 'user')
            ->when($this->jurusanTerkunci(), fn ($q) => $q->where('user_id', $this->petugas()->id))
            ->latest()->take(15)->get();

        return view('livewire.admin.impor', [
            'semuaGelombang' => GelombangYudisium::orderByDesc('tanggal_lulus')->get(),
            'riwayat' => $riwayat,
            'laporan' => $this->lihat ? $riwayat->firstWhere('id', $this->lihat) : $riwayat->first(),
        ]);
    }
}
