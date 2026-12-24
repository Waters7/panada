<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Services\IjazahMerge;
use App\Support\TahunAktif;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/** Checklist proses ijazah per gelombang: rekap per prodi + centang tiap langkah per lulusan. Baca saja; dibatasi jurusan petugas. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Checklist Gelombang')]
class ChecklistGelombang extends KomponenPetugas
{
    /** Langkah checklist, urut proses. */
    public const LANGKAH = [
        'kirim' => 'Verifikasi lulusan', 'setuju' => 'Disetujui jurusan', 'nik' => 'NIK', 'pin' => 'PIN',
        'cetak' => 'Tercetak', 'ttd' => 'Siap diambil', 'terima' => 'Diterima',
    ];

    #[Url(as: 'gel')]
    public ?int $gelombangId = null;

    #[Url]
    public string $prodi = '';

    /** '' semua | masalah | kunci LANGKAH: tampilkan yang langkah itu belum selesai */
    #[Url]
    public string $belum = '';

    #[Url]
    public string $cari = '';

    public function pilihGelombang(int $id): void
    {
        $this->gelombangId = $id;
        $this->prodi = '';
        $this->belum = '';
    }

    public function pilihProdi(string $id): void
    {
        $this->prodi = $this->prodi === $id ? '' : $id;
    }

    /** @return array<string, bool> */
    private function centang(Lulusan $l): array
    {
        return [
            'kirim' => $l->tahap->minimal(TahapIjazah::DikirimLulusan),
            'setuju' => $l->tahap->minimal(TahapIjazah::DisetujuiJurusan),
            'nik' => filled($l->nik_hash),
            'pin' => filled($l->pin_hash),
            'cetak' => $l->tahap->minimal(TahapIjazah::Tercetak),
            'ttd' => $l->tahap->minimal(TahapIjazah::SiapDiambil),
            'terima' => $l->tahap === TahapIjazah::Diterima,
        ];
    }

    private function berikutnya(Lulusan $l, IjazahMerge $merge): string
    {
        $kurang = $l->tahap->minimal(TahapIjazah::DisetujuiJurusan) && ! $l->tahap->minimal(TahapIjazah::Tercetak) ? $merge->kekurangan($l) : [];

        return match (true) {
            $l->tahap === TahapIjazah::Diterima => 'Selesai',
            $l->masalah_terbuka > 0 => 'Selesaikan masalah',
            $kurang !== [] => 'Lengkapi: '.implode(', ', $kurang),
            $l->tahap === TahapIjazah::SiapDiambil => 'Serahkan ijazah (tanda terima)',
            $l->tahap === TahapIjazah::ProsesTtdDirektur => 'Tanda tangan Direktur',
            $l->tahap->minimal(TahapIjazah::Tercetak) => 'Tanda tangan Ketua Jurusan',
            $l->tahap->minimal(TahapIjazah::DisetujuiJurusan) => 'Cetak ijazah',
            $l->tahap === TahapIjazah::DikirimLulusan => 'Persetujuan jurusan',
            default => 'Lulusan memverifikasi draft',
        };
    }

    public function render(IjazahMerge $merge)
    {
        $per = $this->lulusan()->toBase()->selectRaw('gelombang_id, count(*) n, sum(tahap = ?) selesai', [TahapIjazah::Diterima->value])->groupBy('gelombang_id')->get()->keyBy('gelombang_id');
        $semuaGelombang = GelombangYudisium::whereIn('id', $per->keys())->orderByDesc('tanggal_lulus')->get();
        $gelombang = $semuaGelombang->firstWhere('id', $this->gelombangId) ?? $semuaGelombang->first(fn ($g) => $g->tanggal_lulus->year === TahunAktif::ambil()) ?? $semuaGelombang->first();
        $this->gelombangId = $gelombang?->id;

        $semua = $this->lulusan()->with('prodi.jurusan', 'gelombang')->where('gelombang_id', $this->gelombangId)
            ->withCount(['masalah as masalah_terbuka' => fn ($m) => $m->where('status', 'terbuka')])->get()
            ->sortBy([fn ($a, $b) => $a->prodi->urutan <=> $b->prodi->urutan, fn ($a, $b) => strcmp($a->nim, $b->nim)])
            ->map(fn (Lulusan $l) => ['l' => $l, 'ok' => $this->centang($l), 'masalah' => $l->masalah_terbuka > 0])->values();

        $kata = mb_strtolower(trim($this->cari));
        $daftar = $semua
            ->when($this->prodi !== '', fn ($c) => $c->filter(fn ($b) => $b['l']->prodi_id === (int) $this->prodi))
            ->when($this->belum === 'masalah', fn ($c) => $c->where('masalah', true))
            ->when(isset(self::LANGKAH[$this->belum]), fn ($c) => $c->filter(fn ($b) => ! $b['ok'][$this->belum]))
            ->when($kata !== '', fn ($c) => $c->filter(fn ($b) => str_contains(mb_strtolower($b['l']->nama), $kata) || str_contains($b['l']->nim, $kata)))
            ->map(fn ($b) => [...$b, 'berikutnya' => $this->berikutnya($b['l'], $merge)])->values();

        return view('livewire.admin.checklist-gelombang', [
            'semuaGelombang' => $semuaGelombang, 'per' => $per, 'gelombang' => $gelombang,
            'rekap' => $semua->groupBy(fn ($b) => $b['l']->prodi_id)->map(fn ($b) => ['p' => $b->first()['l']->prodi, ...$this->hitung($b)])->values(),
            'total' => $this->hitung($semua),
            'daftar' => $daftar,
            'bolehProfil' => $this->petugas()->can('verifikasi.kelola'),
        ]);
    }

    /** @return array{n: int, ok: array<string, int>, masalah: int} */
    private function hitung(Collection $baris): array
    {
        return [
            'n' => $baris->count(),
            'ok' => collect(self::LANGKAH)->map(fn ($_, $k) => $baris->filter(fn ($b) => $b['ok'][$k])->count())->all(),
            'masalah' => $baris->where('masalah', true)->count(),
        ];
    }
}
