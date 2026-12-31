<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\FormTracer;
use App\Models\Lulusan;
use App\Models\TracerManual as Isian;
use App\Services\RekapTracer;
use App\Services\TracerManualExcel;
use App\Support\Normalisasi;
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
    use FormTracer;

    /** Tahun lulus yang diisi; juga menyaring daftar dan unduhan. */
    #[Url]
    public int $tahun = 0;

    #[Locked]
    public ?int $ubahId = null;

    /** Identitas berasal dari data lulusan PANADA, jadi tidak bisa diubah di sini. */
    #[Locked]
    public bool $terkunci = false;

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

    public function simpan(): void
    {
        $this->rapikanForm();
        // Identitas lulusan PANADA selalu diambil dari datanya, bukan dari kiriman formulir.
        $l = Lulusan::with('prodi', 'gelombang')->where('nim', $this->form['nim'])->first();
        if ($l) {
            $this->pakaiLulusan($l);
        }
        $simpan = $this->periksaForm([
            'tahun' => ['required', Rule::in($this->semuaTahun())],
            'form.nim' => ['required', 'digits_between:5,20', Rule::unique('tracer_manual', 'nim')->ignore($this->ubahId), function ($a, $v, $gagal) {
                if ($galat = $this->kendalaNim($v)) {
                    $gagal($galat);
                }
            }],
        ], ['form.nim.unique' => 'NIM ini sudah diisikan. Ubah isian yang sudah ada di daftar bawah.']);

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
            'bidang' => $this->daftarBidang(),
        ]);
    }
}
