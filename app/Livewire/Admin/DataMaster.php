<?php

namespace App\Livewire\Admin;

use App\Enums\TahapSumprof;
use App\Models\DokumenSk;
use App\Models\GelombangYudisium;
use App\Models\Jurusan;
use App\Models\Penandatangan;
use App\Models\PerguruanTinggi;
use App\Models\Prodi;
use App\Models\ProfilPrinter;
use App\Support\Tanggal;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

/** Data master (M1). Kelola: super admin & admin direktorat. Lihat: admin jurusan & pimpinan. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Data Master')]
class DataMaster extends KomponenPetugas
{
    use WithFileUploads;

    #[Url]
    public string $tab = 'gelombang';

    public array $gel = [];

    public ?int $gelId = null;

    public array $prodiForm = [];

    public ?int $prodiId = null;

    public array $ttd = ['jabatan' => 'kajur', 'jurusan_id' => null, 'nama_gelar' => '', 'nip' => '', 'mulai' => '', 'selesai' => null];

    public ?int $ttdId = null;

    public array $printer = ['nama' => '', 'offset_x_mm' => 0, 'offset_y_mm' => 0, 'skala' => 1];

    public ?int $printerId = null;

    public array $sk = ['gelombang_id' => '', 'jenis' => 'lulusan', 'nomor' => '', 'tanggal' => null, 'perihal' => ''];

    public $berkasSk = null;

    public function mount(): void
    {
        $this->kosongkanGel();
    }

    private function bolehKelola(): void
    {
        abort_unless($this->petugas()->can('master.ubah'), 403, 'Anda tidak punya hak mengubah data master.');
    }

    // ---------- Gelombang ----------
    public function kosongkanGel(): void
    {
        $this->gelId = null;
        $this->gel = ['nama' => '', 'tahun_akademik' => '', 'nomor_sk' => '', 'tanggal_sk' => null, 'tanggal_lulus' => null, 'tanggal_sementara' => false, 'tanggal_ijazah' => null, 'tanggal_wisuda' => null, 'batas_verifikasi' => null, 'draft_dibuka' => false, 'tahap_sumprof' => ''];
    }

    public function ubahGel(int $id): void
    {
        $g = GelombangYudisium::findOrFail($id);
        $this->gelId = $id;
        $this->gel = collect($g->only(array_keys($this->gel)))->map(fn ($v) => match (true) {
            $v instanceof \DateTimeInterface => $v->format('Y-m-d'),
            $v instanceof TahapSumprof => (string) $v->value,
            default => $v ?? '',
        })->all();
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
            'gel.tanggal_ijazah' => 'nullable|required_if:gel.draft_dibuka,true|date|after_or_equal:gel.tanggal_lulus',
            'gel.tanggal_wisuda' => 'nullable|date',
            'gel.batas_verifikasi' => 'nullable|date',
            'gel.draft_dibuka' => 'boolean',
            'gel.tanggal_sementara' => ['boolean', function ($a, $v, $gagal) {
                if ($v && (filled($this->gel['nomor_sk'] ?? null) || filled($this->gel['tanggal_ijazah'] ?? null) || ($this->gel['draft_dibuka'] ?? false))) {
                    $gagal('Tetapkan tanggal lulus dulu (hapus centang perkiraan) sebelum mengisi nomor SK, tanggal ijazah, atau membuka draft.');
                }
            }],
            'gel.tahap_sumprof' => ['nullable', Rule::enum(TahapSumprof::class)],
        ], [
            'gel.tanggal_ijazah.required_if' => 'Isi tanggal ijazah sebelum membuka draft untuk lulusan.',
            'gel.tahun_akademik.regex' => 'Format tahun akademik 2025/2026.',
            'gel.tanggal_lulus.required' => 'Tanggal lulus (tanggal yudisium) wajib diisi.',
            'gel.tanggal_ijazah.after_or_equal' => 'Tanggal ijazah tidak boleh sebelum tanggal lulus.',
        ])['gel'];
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);
        $data['draft_dibuka'] = (bool) ($data['draft_dibuka'] ?? false);
        $data['tanggal_sementara'] = (bool) ($data['tanggal_sementara'] ?? false);
        $g = GelombangYudisium::updateOrCreate(['id' => $this->gelId], $data);
        if ($g->wasChanged('tahap_sumprof') || ($g->wasRecentlyCreated && $g->tahap_sumprof)) {
            activity()->causedBy($this->petugas())->performedOn($g)
                ->withProperties(['tahap_sumprof' => $g->tahap_sumprof?->label()])
                ->log('Tahap sumpah profesi gelombang');
        }
        if ($g->wasChanged(['tanggal_ijazah', 'draft_dibuka']) || $g->wasRecentlyCreated) {
            activity()->causedBy($this->petugas())->performedOn($g)
                ->withProperties(['tanggal_ijazah' => $g->tanggal_ijazah?->toDateString(), 'draft_dibuka' => $g->draft_dibuka])
                ->log('Pengaturan draft gelombang');
        }
        $this->kosongkanGel();
        session()->flash('pesan', 'Gelombang disimpan.');
    }

    // ---------- Prodi ----------
    public function ubahProdi(int $id): void
    {
        $this->prodiId = $id;
        $this->prodiForm = Prodi::findOrFail($id)->only(['kode_prodi', 'nama_singkat', 'nama_resmi', 'gelar', 'label_rekap_tracer', 'label_tracer_kuesioner', 'wajib_sumpah', 'organisasi_profesi_id', 'sumpah_judul', 'sumpah_profesi']);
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
            'prodiForm.organisasi_profesi_id' => 'nullable|exists:organisasi_profesi,id',
            'prodiForm.sumpah_judul' => 'nullable|string|max:120',
            'prodiForm.sumpah_profesi' => 'nullable|string|max:120',
        ], ['prodiForm.kode_prodi.digits' => 'Kode prodi 5 digit.'])['prodiForm'];
        $p->update(array_map(fn ($v) => $v === '' ? null : $v, $data));
        $this->prodiId = null;
        session()->flash('pesan', 'Program studi diperbarui.');
    }

    // ---------- Penandatangan ----------
    /** Ubah data pejabat (salah ketik nama/gelar/NIP atau masa jabatan). */
    public function ubahTtd(int $id): void
    {
        $this->bolehKelola();
        $p = Penandatangan::findOrFail($id);
        $this->ttdId = $id;
        $this->ttd = ['jabatan' => $p->jabatan, 'jurusan_id' => $p->jurusan_id, 'nama_gelar' => $p->nama_gelar, 'nip' => $p->nip,
            'mulai' => $p->mulai->format('Y-m-d'), 'selesai' => $p->selesai?->format('Y-m-d')];
        $this->resetValidation();
    }

    public function batalTtd(): void
    {
        $this->ttdId = null;
        $this->ttd = ['jabatan' => 'kajur', 'jurusan_id' => null, 'nama_gelar' => '', 'nip' => '', 'mulai' => '', 'selesai' => null];
        $this->resetValidation();
    }

    /**
     * Tambah atau ubah penandatangan. Menambah pejabat baru untuk jabatan yang masih terisi
     * (mis. ketua jurusan diganti) otomatis mengakhiri masa jabatan pejabat lama sehari sebelumnya.
     */
    public function simpanTtd(): void
    {
        $this->bolehKelola();
        $data = $this->validate([
            'ttd.jabatan' => 'required|in:direktur,wadir_akademik,kajur',
            'ttd.jurusan_id' => 'nullable|required_if:ttd.jabatan,kajur|exists:jurusan,id',
            'ttd.nama_gelar' => 'required|string|max:150',
            'ttd.nip' => ['required', 'string', 'max:25', 'regex:/^[\d ]+$/'],
            'ttd.mulai' => 'required|date',
            'ttd.selesai' => 'nullable|date|after:ttd.mulai',
        ], ['ttd.jurusan_id.required_if' => 'Pilih jurusan untuk ketua jurusan.', 'ttd.nip.regex' => 'NIP hanya angka (spasi boleh).'])['ttd'];
        if ($data['jabatan'] !== 'kajur') {
            $data['jurusan_id'] = null;
        }
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);
        $data['nama_gelar'] = trim(preg_replace('/\s+/', ' ', $data['nama_gelar']));

        if ($this->ttdId) {
            $p = Penandatangan::findOrFail($this->ttdId);
            $lama = $p->only(['nama_gelar', 'nip', 'mulai', 'selesai']);
            $p->update($data);
            activity()->causedBy($this->petugas())->performedOn($p)->withProperties(['lama' => $lama, 'baru' => $p->only(['nama_gelar', 'nip', 'mulai', 'selesai'])])->log('Ubah penandatangan');
            $pesan = 'Data penandatangan diperbarui.';
        } else {
            $sebelum = Carbon::parse($data['mulai'])->subDay()->toDateString();
            $diganti = Penandatangan::where('jabatan', $data['jabatan'])
                ->where('jurusan_id', $data['jurusan_id'])
                ->whereNull('selesai')->whereDate('mulai', '<=', $sebelum)->get();
            foreach ($diganti as $lama) {
                $lama->update(['selesai' => $sebelum]);
            }
            $p = Penandatangan::create($data);
            activity()->causedBy($this->petugas())->performedOn($p)->withProperties(['menggantikan' => $diganti->pluck('nama_gelar')])->log('Tambah penandatangan');
            $pesan = 'Penandatangan ditambahkan.'.($diganti->isNotEmpty() ? ' Masa jabatan '.$diganti->pluck('nama_gelar')->implode(', ').' diakhiri '.Tanggal::indo(Carbon::parse($sebelum)).'.' : '');
        }
        $this->batalTtd();
        session()->flash('pesan', $pesan);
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

    // ---------- Dokumen SK ----------
    public function simpanSk(): void
    {
        $this->bolehKelola();
        $data = $this->validate([
            'sk.gelombang_id' => ['nullable', Rule::exists('gelombang_yudisium', 'id')],
            'sk.jenis' => ['required', Rule::in(array_keys(DokumenSk::JENIS))],
            'sk.nomor' => 'required|string|max:100',
            'sk.tanggal' => 'required|date',
            'sk.perihal' => 'required|string|max:255',
            'berkasSk' => 'required|file|mimes:pdf|max:12288',
        ], [
            'sk.nomor.required' => 'Nomor SK wajib diisi.',
            'sk.tanggal.required' => 'Tanggal SK wajib diisi.',
            'sk.perihal.required' => 'Perihal (tentang) wajib diisi.',
            'berkasSk.required' => 'Pilih berkas PDF SK.',
            'berkasSk.mimes' => 'Berkas SK harus PDF.',
            'berkasSk.max' => 'Berkas SK maksimal 12 MB.',
        ]);
        $path = $this->berkasSk->storeAs('dokumen-sk', Str::uuid().'.pdf', 'local');
        $d = DokumenSk::create([
            ...$data['sk'],
            'gelombang_id' => $data['sk']['gelombang_id'] ?: null,
            'path' => $path,
            'nama_berkas' => Str::limit($this->berkasSk->getClientOriginalName(), 250, ''),
            'ukuran' => $this->berkasSk->getSize(),
            'diunggah_oleh' => $this->petugas()->id,
        ]);
        activity()->causedBy($this->petugas())->performedOn($d)->withProperties($d->only(['jenis', 'nomor', 'tanggal']))->log('Unggah dokumen SK');
        $this->reset('berkasSk');
        $this->sk = ['gelombang_id' => '', 'jenis' => 'lulusan', 'nomor' => '', 'tanggal' => null, 'perihal' => ''];
        session()->flash('pesan', 'Dokumen SK disimpan.');
    }

    public function hapusSk(int $id): void
    {
        $this->bolehKelola();
        $d = DokumenSk::findOrFail($id);
        Storage::disk('local')->delete($d->path);
        activity()->causedBy($this->petugas())->withProperties($d->only(['jenis', 'nomor', 'tanggal', 'nama_berkas']))->log('Hapus dokumen SK');
        $d->delete();
        session()->flash('pesan', 'Dokumen SK dihapus.');
    }

    public function render()
    {
        return view('livewire.admin.data-master', [
            'boleh' => $this->petugas()->can('master.ubah'),
            'pt' => PerguruanTinggi::first(),
            'gelombang' => GelombangYudisium::withCount('lulusan')->orderByDesc('tanggal_lulus')->get(),
            'prodi' => Prodi::with('jurusan')->orderBy('urutan')->get(),
            'penandatangan' => Penandatangan::with('jurusan')->orderBy('jabatan')->orderByDesc('mulai')->get(),
            'jurusan' => Jurusan::orderBy('id')->get(),
            'semuaPrinter' => ProfilPrinter::orderBy('nama')->get(),
            'dokumenSk' => $this->tab === 'sk' ? DokumenSk::with('gelombang', 'pengunggah')->orderByDesc('tanggal')->orderByDesc('id')->get() : collect(),
        ]);
    }
}
