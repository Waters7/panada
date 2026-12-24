<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Support\TahunAktif;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/**
 * Monitoring tanda terima ijazah: siapa yang sudah tanda tangan / menerima dan siapa yang belum,
 * per tahun dan gelombang. Baca saja; dibatasi jurusan petugas (hak status.lihat).
 */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Monitoring Tanda Terima')]
class MonitoringTandaTerima extends KomponenPetugas
{
    /** Status tanda terima, urut dari selesai ke belum. */
    public const STATUS = [
        'loket' => 'Diterima di loket (TTD)',
        'wisuda' => 'Diterima saat wisuda',
        'isian' => 'Sudah TTD di HP, menunggu petugas',
        'siap' => 'Siap diambil, belum TTD',
        'proses' => 'Ijazah belum siap',
    ];

    /** Status yang dihitung "sudah tanda tangan". */
    public const SUDAH = ['loket', 'wisuda', 'isian'];

    #[Url]
    public string $tahun = '';

    #[Url(as: 'gel')]
    public string $gelombang = '';

    #[Url]
    public string $prodi = '';

    /** '' semua | sudah | belum | kunci STATUS */
    #[Url]
    public string $status = '';

    #[Url]
    public string $cari = '';

    public function updatedTahun(): void
    {
        $this->gelombang = '';
        $this->prodi = '';
    }

    public function updatedGelombang(): void
    {
        $this->prodi = '';
    }

    public function pilihGelombang(int $id): void
    {
        $this->gelombang = $this->gelombang === (string) $id ? '' : (string) $id;
        $this->prodi = '';
    }

    public static function tahunGelombang(GelombangYudisium $g): int
    {
        return (int) ($g->tanggal_wisuda ?? $g->tanggal_lulus)->format('Y');
    }

    public static function statusLulusan(Lulusan $l): string
    {
        return match (true) {
            $l->tandaTerima !== null => $l->tandaTerima->cara === 'wisuda' ? 'wisuda' : 'loket',
            $l->pengisianTandaTerima !== null => 'isian',
            $l->tahap->minimal(TahapIjazah::SiapDiambil) => 'siap',
            default => 'proses',
        };
    }

    public function render()
    {
        $semuaGelombang = GelombangYudisium::whereIn('id', $this->lulusan()->select('gelombang_id')->distinct())
            ->orderByDesc('tanggal_lulus')->orderByDesc('id')->get();
        $daftarTahun = $semuaGelombang->map(fn ($g) => self::tahunGelombang($g))->unique()->sortDesc()->values();
        if ($this->tahun === '' || ! $daftarTahun->contains((int) $this->tahun)) {
            $this->tahun = (string) ($daftarTahun->first(fn ($t) => $t === TahunAktif::ambil()) ?? $daftarTahun->first() ?? '');
        }
        $gelombangTahun = $semuaGelombang->filter(fn ($g) => (string) self::tahunGelombang($g) === $this->tahun)->values();
        if ($this->gelombang !== '' && ! $gelombangTahun->contains('id', (int) $this->gelombang)) {
            $this->gelombang = '';
        }

        $semua = $this->lulusan()->with('prodi', 'gelombang', 'tandaTerima.petugas', 'pengisianTandaTerima')
            ->whereIn('gelombang_id', $gelombangTahun->pluck('id'))->get()
            ->map(fn (Lulusan $l) => ['l' => $l, 's' => self::statusLulusan($l)])
            ->sortBy([fn ($a, $b) => $a['l']->prodi->urutan <=> $b['l']->prodi->urutan, fn ($a, $b) => strcmp($a['l']->nim, $b['l']->nim)])
            ->values();

        $perGelombang = $gelombangTahun->map(fn ($g) => ['g' => $g, ...$this->hitung($semua->filter(fn ($b) => $b['l']->gelombang_id === $g->id))])
            ->filter(fn ($r) => $r['n'] > 0)->values();

        $terpilih = $semua->when($this->gelombang !== '', fn ($c) => $c->filter(fn ($b) => $b['l']->gelombang_id === (int) $this->gelombang));
        $rekapProdi = $terpilih->groupBy(fn ($b) => $b['l']->prodi_id)
            ->map(fn ($b) => ['p' => $b->first()['l']->prodi, ...$this->hitung($b)])->values();

        $kata = mb_strtolower(trim($this->cari));
        $daftar = $terpilih
            ->when($this->prodi !== '', fn ($c) => $c->filter(fn ($b) => $b['l']->prodi_id === (int) $this->prodi))
            ->when($this->status === 'sudah', fn ($c) => $c->filter(fn ($b) => in_array($b['s'], self::SUDAH, true)))
            ->when($this->status === 'belum', fn ($c) => $c->filter(fn ($b) => ! in_array($b['s'], self::SUDAH, true)))
            ->when(isset(self::STATUS[$this->status]), fn ($c) => $c->where('s', $this->status))
            ->when($kata !== '', fn ($c) => $c->filter(fn ($b) => str_contains(mb_strtolower($b['l']->nama), $kata) || str_contains($b['l']->nim, $kata)))
            ->values();

        return view('livewire.admin.monitoring-tanda-terima', [
            'daftarTahun' => $daftarTahun,
            'perGelombang' => $perGelombang,
            'gelTerpilih' => $gelombangTahun->firstWhere('id', (int) $this->gelombang),
            'rekapProdi' => $rekapProdi,
            'total' => $this->hitung($terpilih),
            'daftar' => $daftar,
            'bolehPdf' => $this->petugas()->can('tanda_terima.kelola'),
        ]);
    }

    /** @return array{n: int, sudah: int, belum: int, per: array<string, int>} */
    private function hitung(Collection $baris): array
    {
        $per = collect(self::STATUS)->map(fn ($_, $k) => $baris->where('s', $k)->count())->all();
        $sudah = array_sum(array_intersect_key($per, array_flip(self::SUDAH)));

        return ['n' => $baris->count(), 'sudah' => $sudah, 'belum' => $baris->count() - $sudah, 'per' => $per];
    }
}
