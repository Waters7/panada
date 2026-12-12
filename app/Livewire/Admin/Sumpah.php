<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\Prodi;
use App\Models\SumpahAcara;
use App\Models\SumpahPeserta;
use App\Services\SumpahService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

/** Sumpah profesi (kerangka): acara, peserta per agama, templat dokumen, kehadiran. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Sumpah Profesi')]
class Sumpah extends KomponenPetugas
{
    use WithFileUploads;

    #[Url(as: 'acara')]
    public ?int $acaraId = null;

    public array $form = [];

    public array $templat = [];

    public function mount(): void
    {
        $this->formBaru();
    }

    private function formBaru(): void
    {
        $this->form = [
            'nama' => 'Pengambilan Sumpah Profesi Ners',
            'waktu' => now()->addMonth()->setTime(9, 0)->format('Y-m-d\TH:i'),
            'tempat' => 'Aula Poltekkes Kemenkes Manado',
            'pejabat' => '',
            'tahun_lulus' => (int) (GelombangYudisium::max(DB::raw('YEAR(tanggal_lulus)')) ?: now()->year),
            'prodi_ids' => Prodi::where('wajib_sumpah', true)->pluck('id')->map(fn ($i) => (string) $i)->all(),
            'rohaniawan' => array_fill_keys(SumpahService::AGAMA, ''),
        ];
    }

    public function edit(int $id): void
    {
        $a = SumpahAcara::findOrFail($id);
        $this->acaraId = $a->id;
        $this->form = [
            'nama' => $a->nama, 'waktu' => $a->waktu->format('Y-m-d\TH:i'), 'tempat' => $a->tempat, 'pejabat' => $a->pejabat,
            'tahun_lulus' => $a->tahun_lulus, 'prodi_ids' => array_map('strval', $a->prodi_ids ?? []),
            'rohaniawan' => array_merge(array_fill_keys(SumpahService::AGAMA, ''), $a->rohaniawan ?? []),
        ];
    }

    public function baru(): void
    {
        $this->acaraId = null;
        $this->formBaru();
    }

    public function simpan(SumpahService $s): void
    {
        $d = $this->validate([
            'form.nama' => ['required', 'string', 'max:150'],
            'form.waktu' => ['required', 'date'],
            'form.tempat' => ['required', 'string', 'max:150'],
            'form.pejabat' => ['required', 'string', 'max:150'],
            'form.tahun_lulus' => ['required', 'integer', 'between:2000,2100'],
            'form.prodi_ids' => ['required', 'array', 'min:1'],
            'form.prodi_ids.*' => ['exists:prodi,id'],
            'form.rohaniawan.*' => ['nullable', 'string', 'max:150'],
        ], [
            'form.prodi_ids.required' => 'Pilih minimal satu prodi peserta.',
            'form.pejabat.required' => 'Isi pejabat pengambil sumpah.',
        ])['form'];

        $a = SumpahAcara::updateOrCreate(['id' => $this->acaraId], [
            'nama' => $d['nama'], 'waktu' => $d['waktu'], 'tempat' => $d['tempat'], 'pejabat' => $d['pejabat'],
            'tahun_lulus' => $d['tahun_lulus'], 'prodi_ids' => array_map('intval', $d['prodi_ids']),
            'rohaniawan' => array_filter($d['rohaniawan'] ?? []),
        ]);
        $n = $s->isiPeserta($a);
        $this->acaraId = $a->id;
        session()->flash('pesan', "Acara disimpan; {$n} peserta baru ditambahkan.");
    }

    public function hadir(int $pesertaId, bool $hadir = true): void
    {
        SumpahPeserta::where('sumpah_acara_id', $this->acaraId)->findOrFail($pesertaId)->update(['hadir_at' => $hadir ? now() : null]);
    }

    public function keluarkan(int $pesertaId): void
    {
        SumpahPeserta::where('sumpah_acara_id', $this->acaraId)->findOrFail($pesertaId)->delete();
    }

    public function unggahTemplat(string $jenis): void
    {
        abort_unless(array_key_exists($jenis, SumpahService::DOKUMEN), 404);
        $this->validate(["templat.$jenis" => ['required', 'file', 'max:5120', 'extensions:docx']], ["templat.$jenis.extensions" => 'Templat harus berkas .docx.']);
        Storage::disk('local')->putFileAs('sumpah/templat', $this->templat[$jenis], "{$jenis}.docx");
        unset($this->templat[$jenis]);
        session()->flash('pesan', 'Templat '.SumpahService::DOKUMEN[$jenis].' diunggah.');
    }

    public function render(SumpahService $s)
    {
        $a = $this->acaraId ? SumpahAcara::find($this->acaraId) : null;

        return view('livewire.admin.sumpah', [
            'semuaAcara' => SumpahAcara::withCount(['peserta', 'peserta as hadir_count' => fn ($q) => $q->whereNotNull('hadir_at')])->orderByDesc('waktu')->get(),
            'acara' => $a,
            'kelompok' => $a ? $s->perAgama($a) : collect(),
            'semuaProdi' => Prodi::orderBy('urutan')->get(),
            'dokumen' => collect(SumpahService::DOKUMEN)->map(fn ($label, $k) => ['label' => $label, 'ada' => $s->adaTemplat($k)]),
        ]);
    }
}
