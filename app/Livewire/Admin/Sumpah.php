<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\OrganisasiProfesi;
use App\Models\Prodi;
use App\Models\SumpahAcara;
use App\Models\SumpahPeserta;
use App\Services\SumpahNaskahPdf;
use App\Services\SumpahService;
use App\Support\TandaTangan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

/** Sumpah profesi (kerangka): acara, peserta per agama, templat dokumen, kehadiran. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Acara Sumpah Profesi')]
class Sumpah extends KomponenPetugas
{
    use WithFileUploads;

    #[Url(as: 'acara')]
    public ?int $acaraId = null;

    public array $form = [];

    public array $templat = [];

    /** Unggahan tanda tangan rohaniwan per agama (acara ini). */
    public array $ttdRohaniawan = [];

    /** Wakil organisasi profesi: [id => nama] dan unggahan tanda tangannya. */
    public array $wakilOp = [];

    public array $ttdOp = [];

    public function mount(): void
    {
        $this->formBaru();
        $this->wakilOp = OrganisasiProfesi::pluck('wakil_nama', 'id')->map(fn ($n) => (string) $n)->all();
    }

    private function formBaru(): void
    {
        $this->form = [
            'nama' => 'Pengambilan Sumpah Profesi Ners',
            'waktu' => now()->addMonth()->setTime(9, 0)->format('Y-m-d\TH:i'),
            'tempat' => 'Aula Poltekkes Kemenkes Manado',
            'pejabat' => '',
            'tahun_lulus' => (int) (GelombangYudisium::max(DB::raw('YEAR(tanggal_lulus)')) ?: now()->year),
            'prodi_ids' => Prodi::where('wajib_sumpah', true)->orWhereNotNull('organisasi_profesi_id')->pluck('id')->map(fn ($i) => (string) $i)->all(),
            'rohaniawan' => array_fill_keys(SumpahService::AGAMA, ''),
            'nomor_naskah' => OrganisasiProfesi::pluck('singkatan')->mapWithKeys(fn ($s) => [$s => ''])->all(),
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
            'nomor_naskah' => array_merge(OrganisasiProfesi::pluck('singkatan')->mapWithKeys(fn ($s) => [$s => ''])->all(), $a->nomor_naskah ?? []),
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
            'form.nomor_naskah.*' => ['nullable', 'string', 'max:80'],
            'ttdRohaniawan.*' => ['nullable', 'image', 'max:4096'],
        ], [
            'ttdRohaniawan.*.image' => 'Tanda tangan harus berupa gambar (PNG/JPG).',
            'form.prodi_ids.required' => 'Pilih minimal satu prodi peserta.',
            'form.pejabat.required' => 'Isi pejabat pengambil sumpah.',
        ])['form'];

        $a = SumpahAcara::updateOrCreate(['id' => $this->acaraId], [
            'nama' => $d['nama'], 'waktu' => $d['waktu'], 'tempat' => $d['tempat'], 'pejabat' => $d['pejabat'],
            'tahun_lulus' => $d['tahun_lulus'], 'prodi_ids' => array_map('intval', $d['prodi_ids']),
            'rohaniawan' => array_filter($d['rohaniawan'] ?? []),
            'nomor_naskah' => array_filter($d['nomor_naskah'] ?? []),
        ]);
        $ttd = $a->rohaniawan_ttd ?? [];
        foreach ($this->ttdRohaniawan as $agama => $berkas) {
            if ($berkas && in_array($agama, SumpahService::AGAMA, true)) {
                $ttd[$agama] = $this->simpanTtd($berkas, "sumpah/ttd/acara-{$a->id}-".str($agama)->slug().'.png');
            }
        }
        $a->update(['rohaniawan_ttd' => $ttd]);
        $this->ttdRohaniawan = [];
        $n = $s->isiPeserta($a);
        $this->acaraId = $a->id;
        session()->flash('pesan', "Acara disimpan; {$n} peserta baru ditambahkan.");
    }

    /** Nama wakil & tanda tangan organisasi profesi (dipakai semua acara). */
    public function simpanOp(int $id): void
    {
        $op = OrganisasiProfesi::findOrFail($id);
        $this->validate(["wakilOp.$id" => ['nullable', 'string', 'max:150'], "ttdOp.$id" => ['nullable', 'image', 'max:4096']],
            ["ttdOp.$id.image" => 'Tanda tangan harus berupa gambar (PNG/JPG).']);
        $data = ['wakil_nama' => trim((string) ($this->wakilOp[$id] ?? '')) ?: null];
        if ($berkas = $this->ttdOp[$id] ?? null) {
            $data['ttd_path'] = $this->simpanTtd($berkas, 'sumpah/ttd/op-'.str($op->singkatan)->slug().'.png');
            unset($this->ttdOp[$id]);
        }
        $op->update($data);
        session()->flash('pesan', "Wakil {$op->singkatan} disimpan.");
    }

    public function hapusTtdOp(int $id): void
    {
        $op = OrganisasiProfesi::findOrFail($id);
        if ($op->ttd_path) {
            Storage::disk('local')->delete($op->ttd_path);
        }
        $op->update(['ttd_path' => null]);
    }

    /** Simpan tanda tangan yang sudah dirapikan (tepi dipotong, latar transparan) ke disk lokal privat. */
    private function simpanTtd($berkas, string $tujuan): string
    {
        Storage::disk('local')->makeDirectory(dirname($tujuan));
        TandaTangan::rapikan($berkas->getRealPath(), Storage::disk('local')->path($tujuan));

        return $tujuan;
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
            'organisasi' => OrganisasiProfesi::orderBy('singkatan')->get(),
            'kendala' => $a ? $a->peserta()->with('lulusan.prodi')->get()
                ->mapWithKeys(fn ($p) => [$p->id => SumpahNaskahPdf::kendala($p, $a)])->filter() : collect(),
            'dokumen' => collect(SumpahService::DOKUMEN)->map(fn ($label, $k) => ['label' => $label, 'ada' => $s->adaTemplat($k)]),
        ]);
    }
}
