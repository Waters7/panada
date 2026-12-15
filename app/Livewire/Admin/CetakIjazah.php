<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Models\ProfilPrinter;
use App\Services\CetakIjazahService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/** Cetak ijazah di blanko (A4 lanskap) untuk semua lulusan yang verifikasinya sudah disetujui jurusan. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Cetak Ijazah')]
class CetakIjazah extends KomponenPetugas
{
    public const STATUS = ['siap' => 'Siap cetak', 'kurang' => 'Belum lengkap', 'sudah' => 'Sudah dicetak'];

    #[Url]
    public string $status = 'siap';

    #[Url(as: 'gel')]
    public ?int $gelombangId = null;

    #[Url]
    public ?int $prodi = null;

    #[Url]
    public string $cari = '';

    public function updatedGelombangId(): void
    {
        $this->prodi = null;
    }

    public function render(CetakIjazahService $service)
    {
        $status = isset(self::STATUS[$this->status]) ? $this->status : 'siap';
        $u = $this->petugas();
        $dasar = fn () => $this->lulusan()
            ->when($this->gelombangId, fn ($q) => $q->where('gelombang_id', $this->gelombangId))
            ->when($this->prodi, fn ($q) => $q->where('prodi_id', $this->prodi))
            ->cari($this->cari);
        $relasi = ['prodi.jurusan', 'gelombang', 'cetak'];

        $baris = fn ($daftar) => CetakIjazahService::urutkan($daftar)->map(fn (Lulusan $l) => ['l' => $l, 'alasan' => $service->alasan($l, $u)]);
        [$siap, $kurang] = $baris(CetakIjazahService::belumDicetak($dasar())->with($relasi)->get())->partition(fn ($b) => $b['alasan'] === []);
        $sudah = CetakIjazahService::sudahDicetak($dasar());
        $jumlah = ['siap' => $siap->count(), 'kurang' => $kurang->count(), 'sudah' => (clone $sudah)->count()];

        return view('livewire.admin.cetak-ijazah', [
            'aktif' => $status,
            'jumlah' => $jumlah,
            'daftar' => match ($status) {
                'siap' => $siap->values(),
                'kurang' => $kurang->values(),
                default => $baris($sudah->with($relasi)->get()),
            },
            'semuaGelombang' => GelombangYudisium::orderByDesc('tanggal_lulus')->get(),
            'semuaProdi' => Prodi::whereIn('id', $this->lulusan()->when($this->gelombangId, fn ($q) => $q->where('gelombang_id', $this->gelombangId))->distinct()->pluck('prodi_id'))->orderBy('urutan')->get(),
            'printer' => ProfilPrinter::orderBy('nama')->get(),
        ]);
    }
}
