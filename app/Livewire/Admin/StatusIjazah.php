<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Livewire\Concerns\UrutTabel;
use App\Models\GelombangYudisium;
use App\Models\Prodi;
use App\Models\ProfilPrinter;
use App\Services\IjazahMerge;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Status Ijazah (Modul 2): akademik mengubah tahap satuan/massal + mencetak per prodi;
 * admin jurusan & pimpinan hanya melihat status cetak (aturan 6).
 */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Status Ijazah')]
class StatusIjazah extends KomponenPetugas
{
    use UrutTabel, WithPagination;

    #[Url]
    public string $pin = '';

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url]
    public ?int $prodi = null;

    #[Url]
    public ?int $gelombang = null;

    #[Url]
    public string $tahap = '';

    /** @var array<int, bool> */
    public array $pilih = [];

    public string $tahapMassal = '';

    /** @var array<int, array{nim: string, nama: string, alasan: string}> */
    public array $ditolak = [];

    public function updated($prop): void
    {
        if (in_array($prop, ['cari', 'prodi', 'gelombang', 'tahap', 'pin'], true)) {
            $this->resetPage();
            $this->pilih = [];
        }
    }

    private function query()
    {
        return $this->lulusan()
            ->when($this->prodi, fn ($q) => $q->where('prodi_id', $this->prodi))
            ->when($this->gelombang, fn ($q) => $q->where('gelombang_id', $this->gelombang))
            ->when($this->tahap !== '', fn ($q) => $q->where('tahap', (int) $this->tahap))
            ->when($this->pin === 'belum', fn ($q) => $q->whereNull('pin_hash'))
            ->when($this->pin === 'ada', fn ($q) => $q->whereNotNull('pin_hash'))
            ->cari($this->cari);
    }

    public function pilihSemua(bool $nilai, array $ids): void
    {
        foreach ($ids as $id) {
            $this->pilih[(int) $id] = $nilai;
        }
    }

    public function terapkan(): void
    {
        abort_unless($this->petugas()->akademik(), 403);
        $ke = TahapIjazah::tryFrom((int) $this->tahapMassal);
        if ($this->tahapMassal === '' || ! $ke || ! in_array($ke, [TahapIjazah::SiapCetak, TahapIjazah::ProsesTtdKajur, TahapIjazah::ProsesTtdDirektur, TahapIjazah::SiapDiambil], true)) {
            $this->addError('tahapMassal', 'Pilih tahap tujuan.');

            return;
        }
        $ids = array_keys(array_filter($this->pilih));
        if (! $ids) {
            $this->addError('tahapMassal', 'Belum ada lulusan yang dipilih.');

            return;
        }

        $this->ditolak = [];
        $ok = 0;
        foreach ($this->lulusan()->whereIn('id', $ids)->with('prodi', 'gelombang')->get() as $l) {
            $alasan = $l->alasanTidakBisaKe($ke);
            if (! $alasan && $ke->minimal(TahapIjazah::ProsesTtdKajur) && ! $l->tahap->minimal(TahapIjazah::Tercetak)) {
                $alasan = 'Belum tercetak.';
            }
            if (! $alasan && $l->tahap === $ke) {
                $alasan = 'Sudah di tahap ini.';
            }
            if ($alasan) {
                $this->ditolak[] = ['nim' => $l->nim, 'nama' => $l->nama, 'alasan' => $alasan];

                continue;
            }
            $l->pindahTahap($ke, $this->petugas()->pelaku(), 'Ubah massal');
            $ok++;
        }

        $this->pilih = [];
        session()->flash('pesan', "{$ok} lulusan dipindahkan ke tahap {$ke->label()}.".($this->ditolak ? ' '.count($this->ditolak).' dilewati, lihat alasannya.' : ''));
    }

    public function render(IjazahMerge $merge)
    {
        $daftar = $this->query()->with(['prodi.jurusan', 'gelombang', 'cetak.user'])
            ->withCount(['masalah as masalah_terbuka' => fn ($m) => $m->where('status', 'terbuka')])
            ->tap(fn ($q) => $this->terapkanUrut($q, fn ($q) => $q->orderBy('prodi_id')->orderBy('nim')))->paginate(30);

        $semuaProdi = Prodi::when($this->jurusanTerkunci(), fn ($q, $j) => $q->where('jurusan_id', $j))->orderBy('urutan')->get();

        // Ringkasan "38 dari 45 tercetak" per prodi untuk admin jurusan.
        $ringkas = $semuaProdi->map(fn (Prodi $p) => [
            'p' => $p,
            'n' => $this->lulusan()->where('prodi_id', $p->id)->when($this->gelombang, fn ($q) => $q->where('gelombang_id', $this->gelombang))->count(),
            'cetak' => $this->lulusan()->where('prodi_id', $p->id)->when($this->gelombang, fn ($q) => $q->where('gelombang_id', $this->gelombang))->where('tahap', '>=', TahapIjazah::Tercetak->value)->count(),
        ])->filter(fn ($r) => $r['n'] > 0);

        $tanpaPin = $this->lulusan()->whereNull('pin_hash')->when($this->gelombang, fn ($q) => $q->where('gelombang_id', $this->gelombang))
            ->when($this->prodi, fn ($q) => $q->where('prodi_id', $this->prodi))->count();

        return view('livewire.admin.status-ijazah', [
            'tanpaPin' => $tanpaPin,
            'daftar' => $daftar,
            'alasan' => $daftar->getCollection()->mapWithKeys(fn ($l) => [$l->id => array_merge(
                $l->tahap->minimal(TahapIjazah::DisetujuiJurusan) ? [] : ['Belum disetujui jurusan'],
                $merge->kekurangan($l),
            )]),
            'akademik' => $this->petugas()->akademik(),
            'semuaProdi' => $semuaProdi,
            'semuaGelombang' => GelombangYudisium::orderByDesc('tanggal_lulus')->get(),
            'ringkas' => $ringkas,
            'printer' => ProfilPrinter::orderBy('nama')->get(),
        ]);
    }

    protected function kolomUrut(): array
    {
        return self::urutLulusan();
    }
}
