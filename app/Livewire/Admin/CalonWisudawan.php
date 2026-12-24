<?php

namespace App\Livewire\Admin;

use App\Models\CalonWisudawan as Calon;
use App\Models\GelombangYudisium;
use App\Models\Prodi;
use App\Services\CalonWisudawanService;
use App\Support\Normalisasi;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

/** Calon wisudawan: diisi & diajukan admin jurusan (calon.input), divalidasi admin direktorat (calon.validasi). */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Calon Wisudawan')]
class CalonWisudawan extends KomponenPetugas
{
    use WithFileUploads;

    private const KOSONG = ['prodi_id' => '', 'nim' => '', 'nama' => '', 'tempat_lahir' => '', 'tanggal_lahir' => '', 'jk' => '', 'agama' => '',
        'ipk' => '', 'predikat' => '', 'nik' => '', 'email' => '', 'no_wa' => '', 'judul_tugas_akhir' => ''];

    #[Url]
    public string $status = '';

    #[Url]
    public string $prodi = '';

    #[Url]
    public string $cari = '';

    /** @var list<string> */
    public array $pilih = [];

    /** @var array<string, mixed> */
    public array $form = self::KOSONG;

    #[Locked]
    public ?int $ubahId = null;

    public bool $bukaForm = false;

    public $berkas;

    /** @var array<string, mixed>|null */
    #[Locked]
    public ?array $laporan = null;

    public ?int $gelombangId = null;

    public string $catatan = '';

    /** @var list<string> */
    #[Locked]
    public array $gagal = [];

    public function mount(): void
    {
        if (! isset(Calon::STATUS[$this->status])) {
            $this->status = $this->petugas()->can('calon.validasi') ? 'diajukan' : 'draf';
        }
        // Bawaan: gelombang terdekat yang SK-nya belum terbit.
        $this->gelombangId = GelombangYudisium::orderBy('tanggal_lulus')->get()->first(fn ($g) => $g->calon())?->id;
    }

    public function updated(string $prop): void
    {
        if (in_array($prop, ['prodi', 'cari'], true)) {
            $this->reset('pilih', 'gagal');
        }
    }

    public function lihat(string $status): void
    {
        $this->status = isset(Calon::STATUS[$status]) ? $status : 'draf';
        $this->reset('pilih', 'gagal');
    }

    private function wajib(string $hak): void
    {
        abort_unless($this->petugas()->can($hak), 403);
    }

    private function daftarProdi()
    {
        return Prodi::when($this->jurusanTerkunci() !== null, fn ($q) => $q->where('jurusan_id', $this->jurusanTerkunci()))->orderBy('urutan')->get();
    }

    private function query()
    {
        $cari = trim($this->cari);

        return Calon::untuk($this->petugas())->with('prodi', 'penginput')->where('status', $this->status)
            ->when($this->prodi !== '', fn ($q) => $q->where('prodi_id', (int) $this->prodi))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$cari}%")->orWhere('nim', 'like', "{$cari}%")));
    }

    public function pilihSemua(): void
    {
        $semua = $this->query()->pluck('id')->map(fn ($i) => (string) $i)->all();
        $this->pilih = count($this->pilih) === count($semua) ? [] : $semua;
    }

    public function tambah(): void
    {
        $this->wajib('calon.input');
        $this->resetValidation();
        $this->form = self::KOSONG;
        $this->ubahId = null;
        $this->bukaForm = true;
    }

    public function ubah(int $id): void
    {
        $this->wajib('calon.input');
        $c = Calon::untuk($this->petugas())->findOrFail($id);
        abort_unless($c->bisaDiubah(), 403);
        $this->resetValidation();
        $this->form = array_map(fn ($v) => (string) $v, [...self::KOSONG, ...$c->only(array_keys(self::KOSONG))]);
        $this->ubahId = $c->id;
        $this->bukaForm = true;
    }

    public function tutup(): void
    {
        $this->reset('form', 'ubahId', 'bukaForm');
        $this->resetValidation();
    }

    public function simpan(CalonWisudawanService $service): void
    {
        $this->wajib('calon.input');
        $u = $this->petugas();
        $this->form = array_map(fn ($v) => trim(preg_replace('/\s+/', ' ', (string) $v)), [...self::KOSONG, ...array_intersect_key($this->form, self::KOSONG)]);
        $this->form['nim'] = Normalisasi::nim($this->form['nim']);
        $this->form['nik'] = preg_replace('/\D/', '', $this->form['nik']);
        $this->form['ipk'] = str_replace(',', '.', $this->form['ipk']);

        $this->validate([
            'form.prodi_id' => ['required', Rule::in($this->daftarProdi()->pluck('id')->all())],
            'form.nim' => ['required', 'digits_between:8,20', function ($a, $v, $gagal) use ($service, $u) {
                if ($alasan = $service->kendalaNim($v, $u, $this->ubahId)) {
                    $gagal($alasan.'.');
                } elseif (Calon::where('nim', $v)->when($this->ubahId, fn ($q) => $q->whereKeyNot($this->ubahId))->exists()) {
                    $gagal('NIM sudah ada di daftar calon. Ubah data yang sudah ada.');
                }
            }],
            'form.nama' => ['required', 'max:150'],
            'form.tempat_lahir' => ['required', 'max:100'],
            'form.tanggal_lahir' => ['required', 'date_format:Y-m-d', 'before:today'],
            'form.jk' => ['required', 'in:L,P'],
            'form.agama' => ['required', Rule::in(Calon::AGAMA)],
            'form.ipk' => ['required', 'numeric', 'between:0,4'],
            'form.predikat' => ['required', Rule::in(Calon::PREDIKAT)],
            'form.nik' => ['nullable', 'digits:16'],
            'form.email' => ['nullable', 'email', 'max:120'],
            'form.no_wa' => ['nullable', function ($a, $v, $gagal) {
                if (! Normalisasi::wa($v)) {
                    $gagal('Nomor WhatsApp harus berformat 08… atau +62…');
                }
            }],
            'form.judul_tugas_akhir' => ['nullable', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.', 'digits' => ':attribute harus :digits digit.', 'digits_between' => ':attribute harus 8 sampai 20 digit.',
            'between' => ':attribute harus antara 0 dan 4.', 'numeric' => ':attribute harus angka, mis. 3,75.', 'in' => 'Pilih :attribute dari daftar.',
            'email' => 'Periksa ejaan email.', 'before' => 'Periksa tanggal lahir.', 'date_format' => 'Periksa tanggal lahir.', 'max' => ':attribute terlalu panjang.',
        ], [
            'form.prodi_id' => 'Program studi', 'form.nim' => 'NIM', 'form.nama' => 'Nama', 'form.tempat_lahir' => 'Tempat lahir',
            'form.tanggal_lahir' => 'Tanggal lahir', 'form.jk' => 'Jenis kelamin', 'form.agama' => 'Agama', 'form.ipk' => 'IPK', 'form.predikat' => 'Predikat',
            'form.nik' => 'NIK', 'form.email' => 'Email', 'form.judul_tugas_akhir' => 'Judul',
        ]);

        $c = $this->ubahId ? Calon::untuk($u)->findOrFail($this->ubahId) : new Calon;
        abort_unless($c->bisaDiubah(), 403);
        $isi = array_map(fn ($v) => $v === '' ? null : $v, $this->form);
        $c->fill([...$isi, 'no_wa' => $isi['no_wa'] ? Normalisasi::wa($isi['no_wa']) : null, 'email' => $isi['email'] ? strtolower($isi['email']) : null,
            'catatan_sistem' => null, 'diinput_oleh' => $u->id])->save();

        $baru = ! $this->ubahId;
        session()->flash('pesan', "{$c->nama} tersimpan. Data belum terkirim sampai dipilih dan diajukan.");
        $this->lihat($c->status);
        if ($baru) {
            $this->form = [...self::KOSONG, 'prodi_id' => (string) $c->prodi_id];   // siap untuk calon berikutnya
        } else {
            $this->tutup();
        }
    }

    public function hapus(int $id): void
    {
        $this->wajib('calon.input');
        $c = Calon::untuk($this->petugas())->findOrFail($id);
        abort_unless($c->bisaDiubah(), 403);
        $c->delete();
        activity()->causedBy($this->petugas())->withProperties(['nim' => $c->nim])->log('Calon wisudawan dihapus');
        $this->reset('pilih');
        if ($this->ubahId === $id) {
            $this->tutup();
        }
    }

    public function unggah(CalonWisudawanService $service): void
    {
        $this->wajib('calon.input');
        $this->validate(['berkas' => 'required|file|mimes:xlsx,xls|max:10240'], ['berkas.required' => 'Pilih berkas Excel.', 'berkas.mimes' => 'Berkas harus .xlsx atau .xls.']);
        $this->laporan = $service->unggah($this->berkas->getRealPath(), $this->petugas());
        $this->reset('berkas');
        $this->lihat('draf');
    }

    public function ajukan(CalonWisudawanService $service): void
    {
        $this->wajib('calon.input');
        $this->selesai($service->ajukan($this->pilih, $this->petugas()), 'calon diajukan ke admin direktorat');
    }

    public function setujui(CalonWisudawanService $service): void
    {
        $this->wajib('calon.validasi');
        $this->validate(['gelombangId' => 'required|exists:gelombang_yudisium,id'], ['gelombangId.*' => 'Pilih gelombang yudisium tujuan.']);
        $g = GelombangYudisium::findOrFail($this->gelombangId);
        $this->selesai($service->setujui($this->pilih, $g, $this->petugas()), "calon disetujui dan masuk gelombang {$g->nama}");
    }

    public function kembalikan(CalonWisudawanService $service): void
    {
        $this->wajib('calon.validasi');
        $this->validate(['catatan' => 'required|string|min:5|max:500'], ['catatan.*' => 'Tulis apa yang harus diperbaiki jurusan (5–500 huruf).']);
        $this->selesai($service->kembalikan($this->pilih, trim($this->catatan), $this->petugas()), 'calon dikembalikan ke jurusan');
        $this->reset('catatan');
    }

    /** @param  array{ok: int, gagal: list<string>}  $hasil */
    private function selesai(array $hasil, string $teks): void
    {
        $this->reset('pilih');
        $this->gagal = $hasil['gagal'];
        if ($hasil['ok']) {
            session()->flash('pesan', "{$hasil['ok']} {$teks}.");
        }
    }

    public function render()
    {
        $u = $this->petugas();
        $jumlah = Calon::untuk($u)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

        return view('livewire.admin.calon-wisudawan', [
            'jumlah' => collect(Calon::STATUS)->map(fn ($_, $k) => (int) ($jumlah[$k] ?? 0)),
            'daftar' => $this->query()->orderBy('nama')->get()->sortBy(fn ($c) => $c->prodi->urutan)->values(),
            'semuaProdi' => $this->daftarProdi(),
            'semuaGelombang' => GelombangYudisium::orderByDesc('tanggal_lulus')->get(),
            'bolehInput' => $u->can('calon.input'),
            'bolehValidasi' => $u->can('calon.validasi'),
            'bolehProfil' => $u->can('verifikasi.kelola'),
        ]);
    }
}
