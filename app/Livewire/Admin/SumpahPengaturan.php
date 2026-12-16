<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\OrganisasiProfesi;
use App\Models\Penandatangan;
use App\Models\Pengaturan;
use App\Services\SumpahNaskahPdf;
use App\Support\TandaTangan;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

/** Sumpah Profesi → Pengaturan format: isian naskah sumprof (rohaniwan, saksi OP, tanda tangan direktur, tanggal & nomor surat per agama tiap gelombang). */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Format Sumprof')]
class SumpahPengaturan extends KomponenPetugas
{
    use WithFileUploads;

    public array $rohaniwan = [];

    public array $ttdRohaniwan = [];

    public $ttdDirektur = null;

    public array $wakilOp = [];

    public array $ttdOp = [];

    #[Url(as: 'gel')]
    public ?int $gelombangId = null;

    public ?string $tanggalSumpah = null;

    public array $nomor = [];

    public function mount(): void
    {
        foreach (array_keys(SumpahNaskahPdf::IKRAR) as $ag) {
            $this->rohaniwan[$ag] = (string) Pengaturan::ambil("sumprof_rohaniwan_{$ag}");
        }
        $this->wakilOp = OrganisasiProfesi::pluck('wakil_nama', 'id')->map(fn ($n) => (string) $n)->all();
        $this->gelombangId ??= GelombangYudisium::orderByDesc('tanggal_lulus')->value('id');
        $this->muatGelombang();
    }

    public function updatedGelombangId(): void
    {
        $this->muatGelombang();
    }

    private function muatGelombang(): void
    {
        $g = $this->gelombangId ? GelombangYudisium::find($this->gelombangId) : null;
        $this->tanggalSumpah = $g?->tanggal_sumpah?->format('Y-m-d');
        $this->nomor = collect(array_keys(SumpahNaskahPdf::IKRAR))
            ->mapWithKeys(fn ($ag) => [$ag => (string) ($g?->nomor_sumpah[$ag] ?? '')])->all();
    }

    public function simpan(): void
    {
        $this->validate([
            'rohaniwan.*' => ['nullable', 'string', 'max:150'],
            'ttdRohaniwan.*' => ['nullable', 'image', 'max:4096'],
            'ttdDirektur' => ['nullable', 'image', 'max:4096'],
            'wakilOp.*' => ['nullable', 'string', 'max:150'],
            'ttdOp.*' => ['nullable', 'image', 'max:4096'],
            'tanggalSumpah' => ['nullable', 'date'],
            'nomor.*' => ['nullable', 'string', 'max:80'],
        ], ['*.image' => 'Tanda tangan harus berupa gambar (PNG/JPG).', 'ttdRohaniwan.*.image' => 'Tanda tangan harus berupa gambar (PNG/JPG).', 'ttdOp.*.image' => 'Tanda tangan harus berupa gambar (PNG/JPG).']);

        $oleh = $this->petugas()->id;
        foreach (array_keys(SumpahNaskahPdf::IKRAR) as $ag) {
            Pengaturan::simpan("sumprof_rohaniwan_{$ag}", trim($this->rohaniwan[$ag] ?? ''), $oleh);
            if ($berkas = $this->ttdRohaniwan[$ag] ?? null) {
                Pengaturan::simpan("sumprof_ttd_rohaniwan_{$ag}", $this->simpanTtd($berkas, 'sumpah/ttd/rohaniwan-'.str($ag)->slug().'.png'), $oleh);
            }
        }
        if ($this->ttdDirektur) {
            Pengaturan::simpan('sumprof_ttd_direktur', $this->simpanTtd($this->ttdDirektur, 'sumpah/ttd/direktur.png'), $oleh);
        }
        foreach (OrganisasiProfesi::all() as $op) {
            $data = ['wakil_nama' => trim((string) ($this->wakilOp[$op->id] ?? '')) ?: null];
            if ($berkas = $this->ttdOp[$op->id] ?? null) {
                $data['ttd_path'] = $this->simpanTtd($berkas, 'sumpah/ttd/op-'.str($op->singkatan)->slug().'.png');
            }
            $op->update($data);
        }
        if ($g = $this->gelombangId ? GelombangYudisium::find($this->gelombangId) : null) {
            $tahun = (int) ($this->tanggalSumpah ? substr($this->tanggalSumpah, 0, 4) : $g->tanggal_lulus->format('Y'));
            $g->update(['tanggal_sumpah' => $this->tanggalSumpah ?: null, 'nomor_sumpah' => SumpahNaskahPdf::susunNomor($this->nomor, $tahun) ?: null]);
            $this->muatGelombang();
        }
        activity()->causedBy($this->petugas())->log('Pengaturan format sumpah profesi diubah');
        $this->reset('ttdRohaniwan', 'ttdDirektur', 'ttdOp');
        session()->flash('pesan', 'Pengaturan format sumpah profesi disimpan.');
    }

    /** Hapus satu tanda tangan: jenis direktur | rohaniwan:{agama} | op:{id}. */
    public function hapusTtd(string $jenis): void
    {
        [$apa, $kunci] = array_pad(explode(':', $jenis, 2), 2, null);
        $path = match ($apa) {
            'direktur' => Pengaturan::ambil('sumprof_ttd_direktur'),
            'rohaniwan' => Pengaturan::ambil("sumprof_ttd_rohaniwan_{$kunci}"),
            'op' => OrganisasiProfesi::find($kunci)?->ttd_path,
            default => null,
        };
        if ($path) {
            Storage::disk('local')->delete($path);
        }
        match ($apa) {
            'direktur' => Pengaturan::simpan('sumprof_ttd_direktur', null),
            'rohaniwan' => Pengaturan::simpan("sumprof_ttd_rohaniwan_{$kunci}", null),
            'op' => OrganisasiProfesi::whereKey($kunci)->update(['ttd_path' => null]),
            default => null,
        };
    }

    private function simpanTtd($berkas, string $tujuan): string
    {
        Storage::disk('local')->makeDirectory(dirname($tujuan));
        TandaTangan::rapikan($berkas->getRealPath(), Storage::disk('local')->path($tujuan));

        return $tujuan;
    }

    public function render()
    {
        $g = $this->gelombangId ? GelombangYudisium::find($this->gelombangId) : null;

        return view('livewire.admin.sumpah-pengaturan', [
            'direktur' => Penandatangan::aktif('direktur', null, $g?->tanggal_sumpah ?? $g?->tanggal_lulus ?? now()),
            'adaTtdDirektur' => Pengaturan::terisi('sumprof_ttd_direktur'),
            'adaTtdRohaniwan' => collect(array_keys(SumpahNaskahPdf::IKRAR))->mapWithKeys(fn ($ag) => [$ag => Pengaturan::terisi("sumprof_ttd_rohaniwan_{$ag}")]),
            'organisasi' => OrganisasiProfesi::orderBy('singkatan')->get(),
            'semuaGelombang' => GelombangYudisium::orderByDesc('tanggal_lulus')->get(),
            'gelombang' => $g,
        ]);
    }
}
