<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Models\TracerImport;
use App\Models\TracerJawaban;
use App\Support\Tanggal;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/**
 * Data alumni per prodi: semua lulusan (termasuk yang ijazahnya masih diproses) dengan tanggal yudisium & wisuda,
 * NIK, kontak, dan status tracer. Admin jurusan hanya melihat jurusannya. NIK lengkap hanya bila diminta (tercatat).
 */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Data Alumni')]
class DataAlumni extends KomponenPetugas
{
    #[Url]
    public ?int $tahun = null;

    #[Url(as: 'gel')]
    public ?int $gelombangId = null;

    #[Url]
    public string $jurusan = '';

    #[Url]
    public string $prodi = '';

    /** '' semua | sudah | belum */
    #[Url]
    public string $tracer = '';

    #[Url]
    public string $cari = '';

    public bool $nikLengkap = false;

    public function mount(): void
    {
        $this->tahun ??= (int) (GelombangYudisium::max('tanggal_lulus') ? substr((string) GelombangYudisium::max('tanggal_lulus'), 0, 4) : now()->year);
    }

    public function updatedNikLengkap(bool $nilai): void
    {
        if ($nilai) {
            activity()->causedBy($this->petugas())->withProperties(['tahun' => $this->tahun, 'jurusan' => $this->jurusanTerkunci() ?? ($this->jurusan ?: 'semua')])
                ->log('Menampilkan NIK lengkap di Data Alumni');
        }
    }

    public function updated(string $prop): void
    {
        if ($prop === 'jurusan') {
            $this->prodi = '';
        }
    }

    /** @return Collection<int, array<string, mixed>> */
    private function baris(): Collection
    {
        $kunci = $this->jurusanTerkunci();
        $lulusan = $this->lulusan()->with('prodi.jurusan', 'gelombang')
            ->whereHas('gelombang', fn ($q) => $q->whereYear('tanggal_lulus', $this->tahun))
            ->when($this->gelombangId, fn ($q) => $q->where('gelombang_id', $this->gelombangId))
            ->when(! $kunci && $this->jurusan !== '', fn ($q) => $q->whereHas('prodi', fn ($p) => $p->where('jurusan_id', (int) $this->jurusan)))
            ->when($this->prodi !== '', fn ($q) => $q->where('prodi_id', (int) $this->prodi))
            ->cari($this->cari)
            ->get();

        // Status tracer: impor terbaru, sama dengan modul Tracer Study.
        $impor = TracerImport::terbaru();
        $jawaban = $impor ? TracerJawaban::where('tracer_import_id', $impor->id)->terhitung()
            ->whereIn('lulusan_id', $lulusan->modelKeys())->orderBy('ada_jawaban')->orderBy('id')->get()->keyBy('lulusan_id') : collect();
        $kontakTracer = TracerJawaban::whereIn('lulusan_id', $lulusan->modelKeys())->orderBy('id')->get(['lulusan_id', 'email', 'wa'])->groupBy('lulusan_id');

        return $lulusan->map(function (Lulusan $l) use ($jawaban, $kontakTracer) {
            $j = $jawaban->get($l->id);
            $t = $kontakTracer->get($l->id, collect());
            $nik = $l->nik;

            return [
                'l' => $l,
                'yudisium' => Tanggal::indo($l->gelombang->tanggal_lulus),
                'wisuda' => $l->gelombang->tanggal_wisuda ? Tanggal::indo($l->gelombang->tanggal_wisuda) : 'belum dijadwalkan',
                'nik' => $nik ? ($this->nikLengkap ? $nik : Lulusan::samarkanNik($nik)) : '–',
                'wa' => $l->no_wa ?: ($t->pluck('wa')->filter()->last() ?: null),
                'email' => $l->email ?: ($t->pluck('email')->filter()->last() ?: null),
                'tracer' => $j?->ada_jawaban ? 'sudah' : ($j ? 'akun' : 'belum'),
            ];
        })
            ->when($this->tracer === 'sudah', fn ($c) => $c->where('tracer', 'sudah'))
            ->when($this->tracer === 'belum', fn ($c) => $c->where('tracer', '!=', 'sudah'))
            ->sortBy(fn ($b) => sprintf('%05d %s', $b['l']->prodi->urutan, mb_strtolower($b['l']->nama)))
            ->values();
    }

    public function render()
    {
        $kunci = $this->jurusanTerkunci();
        $baris = $this->baris();

        return view('livewire.admin.data-alumni', [
            'perProdi' => $baris->groupBy(fn ($b) => $b['l']->prodi_id),
            'jumlah' => $baris->count(),
            'sudahTracer' => $baris->where('tracer', 'sudah')->count(),
            'semuaTahun' => GelombangYudisium::selectRaw('distinct YEAR(tanggal_lulus) as t')->orderByDesc('t')->pluck('t'),
            'semuaGelombang' => GelombangYudisium::whereYear('tanggal_lulus', $this->tahun)->orderBy('tanggal_lulus')->get(),
            'semuaJurusan' => $this->daftarJurusan(),
            'semuaProdi' => Prodi::query()
                ->when($kunci, fn ($q) => $q->where('jurusan_id', $kunci))
                ->when(! $kunci && $this->jurusan !== '', fn ($q) => $q->where('jurusan_id', (int) $this->jurusan))
                ->orderBy('urutan')->get(['id', 'nama_singkat', 'kelas']),
            'terkunci' => (bool) $kunci,
            'imporTracer' => TracerImport::terbaru(),
        ]);
    }
}
