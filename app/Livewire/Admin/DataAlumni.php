<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Models\TracerImport;
use App\Models\TracerJawaban;
use App\Support\Tanggal;
use Illuminate\Database\Eloquent\Builder;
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

    public function mount(): void
    {
        $this->tahun ??= (int) (GelombangYudisium::max('tanggal_lulus') ? substr((string) GelombangYudisium::max('tanggal_lulus'), 0, 4) : now()->year);
        if ($this->nikLengkap()) {
            activity()->causedBy($this->petugas())->withProperties(['tahun' => $this->tahun])->log('Membuka Data Alumni dengan NIK lengkap');
        }
    }

    /** NIK utuh hanya untuk hak "alumni.nik" (super admin, admin tracer); selain itu tersamar. */
    private function nikLengkap(): bool
    {
        return $this->petugas()->can('alumni.nik');
    }

    /**
     * Admin tracer bekerja lintas jurusan: akun tracer tanpa jurusan melihat semua jurusan.
     * Akun yang punya jurusan (admin jurusan) tetap dibatasi jurusannya.
     */
    protected function jurusanTerkunci(): ?int
    {
        $u = $this->petugas();
        if ($u->terbatasJurusan() && ! $u->jurusan_id && $u->can('tracer.kelola')) {
            return null;
        }

        return parent::jurusanTerkunci();
    }

    protected function lulusan(): Builder
    {
        $kunci = $this->jurusanTerkunci();

        return Lulusan::query()->when($kunci, fn ($q) => $q->whereHas('prodi', fn ($p) => $p->where('jurusan_id', $kunci)));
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

        $nikLengkap = $this->nikLengkap();

        return $lulusan->map(function (Lulusan $l) use ($jawaban, $kontakTracer, $nikLengkap) {
            $j = $jawaban->get($l->id);
            $t = $kontakTracer->get($l->id, collect());
            $nik = $l->nik;

            return [
                'l' => $l,
                'yudisium' => Tanggal::indo($l->gelombang->tanggal_lulus),
                'wisuda' => $l->gelombang->tanggal_wisuda ? Tanggal::indo($l->gelombang->tanggal_wisuda) : 'belum dijadwalkan',
                'nik' => $nik ? ($nikLengkap ? $nik : Lulusan::samarkanNik($nik)) : '–',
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
            'nikLengkap' => $this->nikLengkap(),
            'imporTracer' => TracerImport::terbaru(),
        ]);
    }
}
