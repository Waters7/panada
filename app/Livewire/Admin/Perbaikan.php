<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Enums\TahapPerbaikan;
use App\Models\Lulusan;
use App\Models\PerbaikanIjazah;
use App\Rules\PinIjazah;
use App\Services\IjazahMerge;
use App\Services\LembarPerbaikan;
use App\Services\PerbaikanService;
use App\Support\Normalisasi;
use App\Support\Tanggal;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** Perbaikan ijazah (SPEC Modul 7): PIN baru, baris Tertulis → Seharusnya, lembar A4 lanskap, tahap perbaikan. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Perbaikan Ijazah')]
class Perbaikan extends KomponenPetugas
{
    use WithPagination;

    #[Url(as: 'nim')]
    public string $nim = '';

    #[Url]
    public string $status = 'berjalan';

    public string $pinBaru = '';

    public string $dasar = '';

    /** @var list<array{komponen: string, tertulis: string, seharusnya: string}> */
    public array $baris = [];

    public function mount(): void
    {
        $this->dasar = config('panada.perbaikan.dasar')[0];
        $this->baris = [$this->barisKosong()];
    }

    private function barisKosong(string $komponen = 'nama'): array
    {
        return ['komponen' => $komponen, 'tertulis' => $this->nilaiLama($komponen), 'seharusnya' => ''];
    }

    private function terpilih(): ?Lulusan
    {
        $nim = Normalisasi::nim($this->nim);

        return $nim !== '' ? Lulusan::with('prodi.jurusan', 'gelombang', 'perbaikan.pengaju')->where('nim', $nim)->first() : null;
    }

    /** Nilai pada ijazah lama untuk satu jenis data (dari makro cetak ijazah). */
    private function nilaiLama(string $komponen): string
    {
        $kunci = PerbaikanIjazah::KOMPONEN[$komponen][1] ?? null;
        $l = $kunci ? $this->terpilih() : null;

        return $l ? (string) (app(IjazahMerge::class)->data($l)[$kunci] ?? '') : '';
    }

    public function updatedNim(): void
    {
        $this->reset('pinBaru');
        $this->resetErrorBag();
        $this->baris = [$this->barisKosong()];
    }

    public function updatedBaris(mixed $nilai, ?string $kunci = null): void
    {
        [$i, $kolom] = array_pad(explode('.', (string) $kunci), 2, null);
        if ($kolom === 'komponen' && isset($this->baris[$i])) {
            $this->baris[$i]['tertulis'] = $this->nilaiLama((string) $nilai);
        }
    }

    public function tambahBaris(): void
    {
        $dipakai = array_column($this->baris, 'komponen');
        $berikut = collect(array_keys(PerbaikanIjazah::KOMPONEN))->first(fn ($k) => ! in_array($k, $dipakai, true)) ?? 'lain';
        $this->baris[] = $this->barisKosong($berikut);
    }

    public function hapusBaris(int $i): void
    {
        unset($this->baris[$i]);
        $this->baris = array_values($this->baris) ?: [$this->barisKosong()];
    }

    public function pakaiSaran(int $i): void
    {
        if ($saran = Tanggal::saranDariSerial($this->baris[$i]['tertulis'] ?? '')) {
            $this->baris[$i]['seharusnya'] = $saran;
        }
    }

    /** Alasan lulusan belum bisa diajukan perbaikan, atau null. */
    private function alasanTidakBisa(Lulusan $l): ?string
    {
        if (! $l->tahap->minimal(TahapIjazah::Tercetak)) {
            return 'Ijazah belum tercetak. Kesalahan sebelum cetak diperbaiki lewat Koreksi data di profil lulusan.';
        }
        if ($l->perbaikan->contains(fn ($p) => ! $p->tahap->selesai())) {
            return 'Masih ada perbaikan yang berjalan untuk lulusan ini. Selesaikan dulu sebelum mengajukan yang baru.';
        }

        return null;
    }

    public function simpan(PerbaikanService $service): void
    {
        $l = $this->terpilih();
        abort_unless($l, 404);
        abort_if($alasan = $this->alasanTidakBisa($l), 409, $alasan ?? '');

        $this->pinBaru = preg_replace('/\D/', '', $this->pinBaru);
        $this->baris = array_values(array_map(fn ($b) => [
            'komponen' => $b['komponen'], 'tertulis' => trim($b['tertulis']), 'seharusnya' => trim($b['seharusnya']),
        ], $this->baris));

        $this->validate([
            'pinBaru' => ['required', new PinIjazah(
                config('panada.kode_pt'), (string) $l->prodi->kode_prodi, (int) $l->gelombang->tanggal_lulus->format('Y'), $l->pin ?: null,
            )],
            'dasar' => ['required', 'string', 'max:200'],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.komponen' => ['required', Rule::in(array_keys(PerbaikanIjazah::KOMPONEN))],
            'baris.*.tertulis' => ['required', 'string', 'max:200'],
            'baris.*.seharusnya' => ['required', 'string', 'max:200'],
        ], [
            'pinBaru.required' => 'PIN baru wajib diisi. Perbaikan ijazah memakai Nomor Ijazah Nasional baru.',
            'baris.required' => 'Isi minimal satu baris Tertulis/Seharusnya.',
            'baris.*.tertulis.required' => 'Kolom Tertulis wajib diisi.',
            'baris.*.seharusnya.required' => 'Kolom Seharusnya wajib diisi.',
        ]);

        foreach ($this->baris as $i => $b) {
            if ($b['tertulis'] === $b['seharusnya']) {
                $this->addError("baris.{$i}.seharusnya", 'Seharusnya tidak boleh sama dengan Tertulis.');

                return;
            }
        }
        if (PerbaikanIjazah::pinTerpakai($this->pinBaru)) {
            $this->addError('pinBaru', 'PIN ini sudah dipakai ijazah atau perbaikan lain.');

            return;
        }

        $service->ajukan($l, ['pin_baru' => $this->pinBaru, 'dasar' => $this->dasar, 'baris' => $this->baris], $this->petugas());
        $this->reset('pinBaru');
        $this->baris = [$this->barisKosong()];
        session()->flash('pesan', "Perbaikan ijazah {$l->nama} diajukan. Cetak lembar perbaikan dari daftar di bawah.");
    }

    public function naikTahap(int $id, PerbaikanService $service): void
    {
        $p = PerbaikanIjazah::with('lulusan')->findOrFail($id);
        $ke = $service->naikTahap($p, $this->petugas());
        session()->flash('pesan', "Perbaikan {$p->lulusan->nama}: {$ke->label()}.");
    }

    public function render()
    {
        $l = $this->terpilih();

        return view('livewire.admin.perbaikan', [
            'l' => $l,
            'lama' => $l ? app(IjazahMerge::class)->data($l) : null,
            'alasan' => $l ? $this->alasanTidakBisa($l) : null,
            'komponen' => PerbaikanIjazah::KOMPONEN,
            'saran' => array_map(fn ($b) => Tanggal::saranDariSerial($b['tertulis'] ?? ''), $this->baris),
            'daftar' => PerbaikanIjazah::with('lulusan.prodi', 'pengaju')
                ->when($this->status === 'berjalan', fn ($q) => $q->berjalan())
                ->when($this->status === 'selesai', fn ($q) => $q->where('tahap', TahapPerbaikan::Diserahkan->value))
                ->latest()->paginate(15),
            'jumlahBerjalan' => PerbaikanIjazah::berjalan()->count(),
            'caraPdf' => LembarPerbaikan::caraPdf(),
        ]);
    }
}
