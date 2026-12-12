<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\Jurusan;
use App\Models\Penandatangan;
use App\Models\PerguruanTinggi;
use App\Models\Prodi;
use App\Models\ProfilPrinter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/** Data master (M1). Kelola: super admin & admin direktorat. Lihat: admin jurusan & pimpinan. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Data Master')]
class DataMaster extends KomponenPetugas
{
    #[Url]
    public string $tab = 'gelombang';

    public array $gel = [];

    public ?int $gelId = null;

    public array $prodiForm = [];

    public ?int $prodiId = null;

    public array $ttd = ['jabatan' => 'kajur', 'jurusan_id' => null, 'nama_gelar' => '', 'nip' => '', 'mulai' => '', 'selesai' => null];

    public array $printer = ['nama' => '', 'offset_x_mm' => 0, 'offset_y_mm' => 0, 'skala' => 1];

    public ?int $printerId = null;

    public function mount(): void
    {
        $this->kosongkanGel();
    }

    private function bolehKelola(): void
    {
        abort_unless($this->petugas()->akademik(), 403, 'Hanya bagian akademik yang dapat mengubah data master.');
    }

    // ---------- Gelombang ----------
    public function kosongkanGel(): void
    {
        $this->gelId = null;
        $this->gel = ['nama' => '', 'tahun_akademik' => '', 'nomor_sk' => '', 'tanggal_sk' => null, 'tanggal_lulus' => null, 'tanggal_ijazah' => null, 'tanggal_wisuda' => null, 'batas_verifikasi' => null];
    }

    public function ubahGel(int $id): void
    {
        $g = GelombangYudisium::findOrFail($id);
        $this->gelId = $id;
        $this->gel = collect($g->only(array_keys($this->gel)))->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v)->all();
    }

    public function simpanGel(): void
    {
        $this->bolehKelola();
        $data = $this->validate([
            'gel.nama' => 'required|string|max:60',
            'gel.tahun_akademik' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'gel.nomor_sk' => 'nullable|string|max:100',
            'gel.tanggal_sk' => 'nullable|date',
            'gel.tanggal_lulus' => 'required|date',
            'gel.tanggal_ijazah' => 'nullable|date|after_or_equal:gel.tanggal_lulus',
            'gel.tanggal_wisuda' => 'nullable|date',
            'gel.batas_verifikasi' => 'nullable|date',
        ], [
            'gel.tahun_akademik.regex' => 'Format tahun akademik 2025/2026.',
            'gel.tanggal_lulus.required' => 'Tanggal lulus (tanggal yudisium) wajib diisi.',
            'gel.tanggal_ijazah.after_or_equal' => 'Tanggal ijazah tidak boleh sebelum tanggal lulus.',
        ])['gel'];
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);
        GelombangYudisium::updateOrCreate(['id' => $this->gelId], $data);
        $this->kosongkanGel();
        session()->flash('pesan', 'Gelombang disimpan.');
    }

    // ---------- Prodi ----------
    public function ubahProdi(int $id): void
    {
        $this->prodiId = $id;
        $this->prodiForm = Prodi::findOrFail($id)->only(['kode_prodi', 'nama_singkat', 'nama_resmi', 'gelar', 'label_rekap_tracer', 'label_tracer_kuesioner', 'wajib_sumpah']);
    }

    public function simpanProdi(): void
    {
        $this->bolehKelola();
        $p = Prodi::findOrFail($this->prodiId);
        $data = $this->validate([
            'prodiForm.kode_prodi' => ['nullable', 'digits:5', Rule::unique('prodi', 'kode_prodi')->where('kelas', $p->kelas)->ignore($p->id)],
            'prodiForm.nama_singkat' => 'required|string|max:80',
            'prodiForm.nama_resmi' => 'required|string|max:200',
            'prodiForm.gelar' => 'required|string|max:120',
            'prodiForm.label_rekap_tracer' => 'nullable|string|max:20',
            'prodiForm.label_tracer_kuesioner' => 'nullable|string|max:120',
            'prodiForm.wajib_sumpah' => 'boolean',
        ], ['prodiForm.kode_prodi.digits' => 'Kode prodi 5 digit.'])['prodiForm'];
        $p->update(array_map(fn ($v) => $v === '' ? null : $v, $data));
        $this->prodiId = null;
        session()->flash('pesan', 'Program studi diperbarui.');
    }

    // ---------- Penandatangan ----------
    public function simpanTtd(): void
    {
        $this->bolehKelola();
        $data = $this->validate([
            'ttd.jabatan' => 'required|in:direktur,wadir_akademik,kajur',
            'ttd.jurusan_id' => 'nullable|required_if:ttd.jabatan,kajur|exists:jurusan,id',
            'ttd.nama_gelar' => 'required|string|max:150',
            'ttd.nip' => 'required|string|max:25',
            'ttd.mulai' => 'required|date',
            'ttd.selesai' => 'nullable|date|after:ttd.mulai',
        ], ['ttd.jurusan_id.required_if' => 'Pilih jurusan untuk ketua jurusan.'])['ttd'];
        if ($data['jabatan'] !== 'kajur') {
            $data['jurusan_id'] = null;
        }
        Penandatangan::create(array_map(fn ($v) => $v === '' ? null : $v, $data));
        $this->ttd = ['jabatan' => 'kajur', 'jurusan_id' => null, 'nama_gelar' => '', 'nip' => '', 'mulai' => '', 'selesai' => null];
        session()->flash('pesan', 'Penandatangan ditambahkan.');
    }

    public function akhiriJabatan(int $id, string $tanggal): void
    {
        $this->bolehKelola();
        $p = Penandatangan::findOrFail($id);
        if (! $tanggal || $tanggal < $p->mulai->format('Y-m-d')) {
            session()->flash('galat', 'Tanggal selesai harus setelah tanggal mulai.');

            return;
        }
        $p->update(['selesai' => $tanggal]);
        session()->flash('pesan', 'Masa jabatan diakhiri.');
    }

    // ---------- Profil printer ----------
    public function ubahPrinter(int $id): void
    {
        $this->printerId = $id;
        $this->printer = ProfilPrinter::findOrFail($id)->only(['nama', 'offset_x_mm', 'offset_y_mm', 'skala']);
    }

    public function simpanPrinter(): void
    {
        $this->bolehKelola();
        $data = $this->validate([
            'printer.nama' => 'required|string|max:80',
            'printer.offset_x_mm' => 'required|numeric|between:-20,20',
            'printer.offset_y_mm' => 'required|numeric|between:-20,20',
            'printer.skala' => 'required|numeric|between:0.9,1.1',
        ])['printer'];
        ProfilPrinter::updateOrCreate(['id' => $this->printerId], $data);
        $this->printerId = null;
        $this->printer = ['nama' => '', 'offset_x_mm' => 0, 'offset_y_mm' => 0, 'skala' => 1];
        session()->flash('pesan', 'Profil printer disimpan.');
    }

    public function render()
    {
        return view('livewire.admin.data-master', [
            'boleh' => $this->petugas()->akademik(),
            'pt' => PerguruanTinggi::first(),
            'gelombang' => GelombangYudisium::withCount('lulusan')->orderByDesc('tanggal_lulus')->get(),
            'prodi' => Prodi::with('jurusan')->orderBy('urutan')->get(),
            'penandatangan' => Penandatangan::with('jurusan')->orderBy('jabatan')->orderByDesc('mulai')->get(),
            'jurusan' => Jurusan::orderBy('id')->get(),
            'semuaPrinter' => ProfilPrinter::orderBy('nama')->get(),
        ]);
    }
}
