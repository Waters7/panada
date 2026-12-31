<?php

namespace App\Livewire\Admin;

use App\Models\Lulusan;
use App\Models\TracerManual as Isian;
use App\Services\RekapTracer;
use App\Services\TracerManualExcel;
use App\Support\Normalisasi;
use App\Support\PilihanTracer;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/**
 * Isi tracer manual: petugas memasukkan jawaban alumni yang belum mengisi di SI-Poltekkes, memakai kolom templat Kemenkes.
 * Identitas diketik langsung karena alumni tahun yang disurvei (2025) tidak ada di data lulusan PANADA.
 */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Isi Tracer Manual')]
class TracerManual extends KomponenPetugas
{
    private const JAWABAN = ['lanjut_studi' => '', 'bekerja' => '', 'alasan_tidak_bekerja' => '', 'jenis_tempat_kerja' => '', 'sesuai_profesi' => '',
        'bidang' => '', 'jabatan' => '', 'instansi' => '', 'provinsi' => '', 'negara' => '', 'tgl_kerja_pertama' => '', 'status_kepegawaian' => ''];

    private const KOSONG = ['nim' => '', 'nama' => '', 'kode_prodi' => '', ...self::JAWABAN];

    /** Tahun lulus yang diisi; juga menyaring daftar dan unduhan. */
    #[Url]
    public int $tahun = 0;

    #[Locked]
    public ?int $ubahId = null;

    /** Identitas berasal dari data lulusan PANADA, jadi tidak bisa diubah di sini. */
    #[Locked]
    public bool $terkunci = false;

    /** @var array<string, mixed> */
    public array $form = self::KOSONG;

    public function mount(): void
    {
        if (! in_array($this->tahun, $this->semuaTahun(), true)) {
            $this->tahun = (int) config('panada.tracer.tahun_survei');
        }
        if ($l = Lulusan::find((int) request()->query('lulusan'))) {
            $this->form['nim'] = $l->nim;
            $this->updatedFormNim();
        }
    }

    /** @return list<int> */
    private function semuaTahun(): array
    {
        return range((int) now()->year, 2013);
    }

    public function updatedTahun(): void
    {
        if (! in_array($this->tahun, $this->semuaTahun(), true)) {
            $this->tahun = (int) config('panada.tracer.tahun_survei');
        }
        if ($this->ubahId || $this->terkunci) {
            $this->batal();
        }
    }

    /** Begitu NIM diketik: isi identitas dari data lulusan bila ada, atau beri tahu bila tidak perlu diisi. */
    public function updatedFormNim(): void
    {
        $nim = Normalisasi::nim($this->form['nim'] ?? '');
        $this->form['nim'] = $nim;
        $this->resetValidation('form.nim');
        if ($this->terkunci) {
            $this->terkunci = false;
            $this->form['nama'] = $this->form['kode_prodi'] = '';
        }
        if ($nim === '') {
            return;
        }
        if ($m = Isian::where('nim', $nim)->when($this->ubahId, fn ($q) => $q->whereKeyNot($this->ubahId))->first()) {
            $this->ubah($m->id);

            return;
        }
        if ($l = Lulusan::with('prodi', 'gelombang')->where('nim', $nim)->first()) {
            $this->pakaiLulusan($l);
        }
        if ($galat = $this->kendalaNim($nim)) {
            $this->addError('form.nim', $galat);
        }
    }

    private function pakaiLulusan(Lulusan $l): void
    {
        $this->form['nama'] = $l->nama;
        $this->form['kode_prodi'] = (string) $l->prodi->kode_prodi;
        $this->tahun = $l->gelombang->tanggal_lulus->year;
        $this->terkunci = true;
    }

    private function kendalaNim(string $nim): ?string
    {
        return app(RekapTracer::class)->sudahDiPortal([$nim])->isNotEmpty()
            ? 'Alumni dengan NIM ini sudah mengisi di SI-Poltekkes, jadi tidak perlu diisikan lagi.' : null;
    }

    public function ubah(int $id): void
    {
        $m = Isian::findOrFail($id);
        $this->resetValidation();
        $ya = fn (?bool $v): string => $v === null ? '' : ($v ? 'ya' : 'tidak');
        $this->form = [
            ...array_map(fn ($v) => (string) $v, [...self::KOSONG, ...$m->only(array_keys(self::KOSONG))]),
            'lanjut_studi' => $ya($m->lanjut_studi), 'bekerja' => $ya($m->bekerja), 'sesuai_profesi' => $ya($m->sesuai_profesi),
            'tgl_kerja_pertama' => $m->tgl_kerja_pertama?->toDateString() ?? '',
        ];
        $this->ubahId = $m->id;
        $this->tahun = $m->tahun_lulus;
        $this->terkunci = $m->lulusan_id !== null;
    }

    public function batal(): void
    {
        $this->reset('form', 'ubahId', 'terkunci');
        $this->resetValidation();
    }

    /** Daftar bidang mengikuti "sesuai profesi": pilihan lama yang tidak cocok dikosongkan. */
    public function updatedFormSesuaiProfesi(): void
    {
        $this->form['bidang'] = '';
    }

    public function simpan(): void
    {
        $this->form = array_map(fn ($v) => trim(preg_replace('/\s+/u', ' ', is_scalar($v) ? (string) $v : '')), [...self::KOSONG, ...array_intersect_key($this->form, self::KOSONG)]);
        $this->form['nim'] = Normalisasi::nim($this->form['nim']);
        // Identitas lulusan PANADA selalu diambil dari datanya, bukan dari kiriman formulir.
        $l = Lulusan::with('prodi', 'gelombang')->where('nim', $this->form['nim'])->first();
        if ($l) {
            $this->pakaiLulusan($l);
        }
        $kerja = $this->form['bekerja'] === 'ya';
        $luar = $this->form['jenis_tempat_kerja'] === PilihanTracer::LUAR_NEGERI;
        $sesuai = match ($this->form['sesuai_profesi']) {
            'ya' => true,
            'tidak' => false,
            default => null,
        };

        // Kolom yang tidak berlaku untuk jawabannya harus kosong (sel abu-abu di templat).
        $kosongkan = $kerja
            ? ['alasan_tidak_bekerja', $luar ? 'provinsi' : 'negara']
            : ['jenis_tempat_kerja', 'sesuai_profesi', 'bidang', 'jabatan', 'instansi', 'provinsi', 'negara', 'tgl_kerja_pertama', 'status_kepegawaian'];
        $this->form = [...$this->form, ...array_fill_keys($kosongkan, '')];

        $tulisan = ['required', 'string', 'min:2', 'max:255', 'not_regex:/^[\d\s.,]+$/'];
        $d = $this->validate([
            'tahun' => ['required', Rule::in($this->semuaTahun())],
            'form.nim' => ['required', 'digits_between:5,20', Rule::unique('tracer_manual', 'nim')->ignore($this->ubahId), function ($a, $v, $gagal) {
                if ($galat = $this->kendalaNim($v)) {
                    $gagal($galat);
                }
            }],
            'form.nama' => $tulisan,
            'form.kode_prodi' => ['required', Rule::in(array_map('strval', array_keys(PilihanTracer::PRODI)))],
            'form.lanjut_studi' => 'required|in:ya,tidak',
            'form.bekerja' => 'required|in:ya,tidak',
            ...($this->form['bekerja'] === 'tidak' ? [
                'form.alasan_tidak_bekerja' => ['required', 'string', 'min:3', 'max:255', 'regex:/\p{L}/u', function ($a, $v, $gagal) {
                    if (mb_strtolower($v) === 'melanjutkan studi' && $this->form['lanjut_studi'] === 'tidak') {
                        $gagal('Alasannya melanjutkan studi, jadi jawaban "melanjutkan studi" di atas harus Ya.');
                    }
                }],
            ] : []),
            ...($kerja ? [
                'form.jenis_tempat_kerja' => ['required', Rule::in(PilihanTracer::JENIS)],
                'form.sesuai_profesi' => 'required|in:ya,tidak',
                'form.bidang' => ['required', Rule::in(PilihanTracer::bidang($sesuai))],
                'form.jabatan' => $tulisan,
                'form.instansi' => $tulisan,
                'form.provinsi' => $luar ? [] : ['required', Rule::in(PilihanTracer::PROVINSI)],
                'form.negara' => $luar ? ['required', Rule::in(PilihanTracer::NEGARA)] : [],
                'form.tgl_kerja_pertama' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
                'form.status_kepegawaian' => ['required', Rule::in(PilihanTracer::KEPEGAWAIAN)],
            ] : []),
        ], [
            'required' => 'Wajib diisi.',
            'in' => 'Pilih dari daftar.',
            'form.nim.digits_between' => 'NIM terdiri dari 5 sampai 20 angka.',
            'form.nim.unique' => 'NIM ini sudah diisikan. Ubah isian yang sudah ada di daftar bawah.',
            'min' => 'Terlalu pendek.',
            'max' => 'Paling banyak 255 huruf.',
            'form.alasan_tidak_bekerja.regex' => 'Alasan harus berupa tulisan.',
            'not_regex' => 'Harus berupa tulisan, bukan angka saja.',
            'form.tgl_kerja_pertama.*' => 'Isi tanggal antara 1 Januari 2000 dan hari ini.',
        ])['form'];

        $simpan = array_map(fn ($v) => $v === '' ? null : $v, [...$this->form, ...$d]);
        $simpan['lanjut_studi'] = $d['lanjut_studi'] === 'ya';
        $simpan['bekerja'] = $kerja;
        $simpan['sesuai_profesi'] = $kerja ? $sesuai : null;

        $m = $this->ubahId ? Isian::findOrFail($this->ubahId) : new Isian;
        $m->fill([...$simpan, 'tahun_lulus' => $this->tahun, 'lulusan_id' => $l?->id, 'user_id' => $this->petugas()->id])->save();
        activity()->causedBy($this->petugas())->performedOn($m)->withProperties(['nim' => $m->nim])->log($m->wasRecentlyCreated ? 'Mengisi tracer manual' : 'Mengubah isian tracer manual');
        $this->batal();
        session()->flash('pesan', "Jawaban {$m->nama} ({$m->nim}) disimpan.");
        $this->js('window.scrollTo({ top: 0 })');   // pesan tampil di atas formulir
    }

    public function hapus(int $id): void
    {
        $m = Isian::findOrFail($id);
        activity()->causedBy($this->petugas())->performedOn($m)->withProperties(['nim' => $m->nim])->log('Menghapus isian tracer manual');
        $m->delete();
        if ($this->ubahId === $m->id) {
            $this->batal();
        }
        session()->flash('pesan', "Isian manual {$m->nama} dihapus.");
    }

    /** @return Collection<int, Isian> */
    private function daftar(): Collection
    {
        return Isian::with('petugas')->where('tahun_lulus', $this->tahun)->latest('updated_at')->latest('id')->get();
    }

    public function unduh(TracerManualExcel $excel, RekapTracer $rekap)
    {
        $daftar = $this->daftar();
        $portal = $rekap->sudahDiPortal($daftar->pluck('nim'));
        $kirim = $daftar->reject(fn ($m) => $portal->has('n'.$m->nim))->sortBy(fn ($m) => $m->kode_prodi.' '.$m->nama);
        if ($kirim->isEmpty()) {
            $this->addError('unduh', 'Belum ada isian yang perlu dikirim.');

            return null;
        }
        try {
            $isi = $excel->buat($kirim, $this->petugas());
        } catch (\RuntimeException $e) {
            $this->addError('unduh', $e->getMessage());

            return null;
        }
        activity()->causedBy($this->petugas())->withProperties(['jumlah' => $kirim->count(), 'tahun' => $this->tahun])->log('Mengunduh templat tracer terisi');

        return response()->streamDownload(fn () => print ($isi), 'tracer-manual-lulusan-'.$this->tahun.'-'.now()->format('d-m-Y').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function render(RekapTracer $rekap)
    {
        $daftar = $this->daftar();

        return view('livewire.admin.tracer-manual', [
            'daftar' => $daftar,
            'portal' => $rekap->sudahDiPortal($daftar->pluck('nim')),
            'semuaTahun' => $this->semuaTahun(),
            'bidang' => PilihanTracer::bidang(match ($this->form['sesuai_profesi'] ?? '') {
                'ya' => true,
                'tidak' => false,
                default => null,
            }),
        ]);
    }
}
