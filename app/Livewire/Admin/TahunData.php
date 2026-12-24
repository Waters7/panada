<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Pengaturan;
use App\Support\TahunAktif;
use App\Support\Tanggal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Tahun data: sisa pekerjaan per tahun, arsip permanen, tahun aktif, dan wadah tahun berikutnya. Tidak ada data yang dihapus. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Tahun Data')]
class TahunData extends KomponenPetugas
{
    /** Langkah yang masih kurang, urut dari yang menahan paling awal. */
    public const SISA = ['masalah' => 'Ada masalah terbuka', 'draft' => 'Lulusan belum mengirim verifikasi draft', 'jurusan' => 'Menunggu persetujuan jurusan',
        'pin' => 'Belum ada PIN', 'cetak' => 'Belum dicetak', 'ttd' => 'Proses tanda tangan', 'ambil' => 'Siap diambil, belum diterima'];

    #[Url]
    public ?int $tahun = null;

    #[Url]
    public string $sisa = '';

    public function mount(): void
    {
        $this->tahun ??= TahunAktif::ambil();
    }

    public function updatedTahun(): void
    {
        $this->sisa = '';
    }

    private function bolehKelola(): void
    {
        abort_unless($this->petugas()->can('master.ubah'), 403, 'Anda tidak punya hak mengubah data master.');
    }

    public static function sisaLulusan(Lulusan $l): ?string
    {
        return match (true) {
            $l->tahap === TahapIjazah::Diterima => null,
            $l->masalah_terbuka > 0 => 'masalah',
            $l->tahap->minimal(TahapIjazah::SiapDiambil) => 'ambil',
            $l->tahap->minimal(TahapIjazah::Tercetak) => 'ttd',
            ! $l->tahap->minimal(TahapIjazah::DikirimLulusan) => 'draft',
            ! $l->tahap->minimal(TahapIjazah::DisetujuiJurusan) => 'jurusan',
            $l->pin_hash === null => 'pin',
            default => 'cetak',
        };
    }

    public function jadikanAktif(int $tahun): void
    {
        $this->bolehKelola();
        abort_unless(GelombangYudisium::whereYear('tanggal_lulus', $tahun)->exists(), 404);
        Pengaturan::simpan(TahunAktif::KUNCI, (string) $tahun, $this->petugas()->id);
        activity()->causedBy($this->petugas())->withProperties(['tahun' => $tahun])->log('Mengubah tahun aktif');
        session()->flash('pesan', "Tahun aktif sekarang {$tahun}. Data tahun lain tetap bisa dibuka lewat pilihan tahun.");
    }

    /** Menyalin pola gelombang "Tahap …" tahun terakhir ke tahun berikutnya; tanggalnya perkiraan sampai SK ditetapkan. */
    public function siapkan(): void
    {
        $this->bolehKelola();
        $dari = (int) GelombangYudisium::max(DB::raw('YEAR(tanggal_lulus)'));
        abort_if($dari === 0, 404);
        // Satu tahun ke depan saja; klik ganda tidak membuat wadah berlapis.
        if ($dari > TahunAktif::ambil()) {
            session()->flash('galat', "Wadah {$dari} sudah ada. Jadikan {$dari} tahun aktif sebelum menyiapkan tahun berikutnya.");

            return;
        }
        $ke = $dari + 1;
        $pola = GelombangYudisium::whereYear('tanggal_lulus', $dari)->where('nama', 'like', 'Tahap%')->orderBy('tanggal_lulus')->get();
        $isi = $pola->isNotEmpty()
            ? $pola->map(fn ($g) => ['nama' => $g->nama, 'tanggal_lulus' => $g->tanggal_lulus->addYearNoOverflow()->toDateString()])
            : collect([['nama' => 'Tahap I', 'tanggal_lulus' => "{$ke}-12-31"]]);
        DB::transaction(function () use ($isi, $dari, $ke) {
            // Kunci tahun yang sedang berjalan supaya wadah baru tidak mengubah tampilan.
            Pengaturan::ambil(TahunAktif::KUNCI) || Pengaturan::simpan(TahunAktif::KUNCI, (string) $dari, $this->petugas()->id);
            foreach ($isi as $g) {
                GelombangYudisium::create([...$g, 'tahun_akademik' => "{$dari}/{$ke}", 'tanggal_sementara' => true, 'draft_dibuka' => false]);
            }
        });
        activity()->causedBy($this->petugas())->withProperties(['tahun' => $ke, 'gelombang' => $isi->pluck('nama')])->log('Menyiapkan wadah tahun data');
        $this->tahun = $ke;
        $this->sisa = '';
        session()->flash('pesan', "Wadah {$ke} siap: ".$isi->pluck('nama')->implode(', ').'. Isi tanggalnya di Data Master setelah ditetapkan.');
    }

    public function arsipkan(int $tahun): void
    {
        $this->bolehKelola();
        abort_unless(GelombangYudisium::whereYear('tanggal_lulus', $tahun)->exists(), 404);
        Artisan::queue('panada:cadangan', ['--arsip' => (string) $tahun]);
        activity()->causedBy($this->petugas())->withProperties(['tahun' => $tahun])->log('Membuat arsip tahun data');
        session()->flash('pesan', "Arsip {$tahun} sedang dibuat. Muat ulang halaman ini sekitar satu menit lagi.");
    }

    /** @return Collection<int, Lulusan> */
    private function lulusanTahun(int $tahun): Collection
    {
        return $this->lulusan()->with('prodi.jurusan', 'gelombang', 'tandaTerima')
            ->whereHas('gelombang', fn ($g) => $g->whereYear('tanggal_lulus', $tahun))
            ->withCount(['masalah as masalah_terbuka' => fn ($m) => $m->where('status', 'terbuka')])->get()
            ->sortBy([fn ($a, $b) => $a->gelombang->tanggal_lulus <=> $b->gelombang->tanggal_lulus,
                fn ($a, $b) => $a->prodi->urutan <=> $b->prodi->urutan, fn ($a, $b) => strcmp($a->nim, $b->nim)])->values();
    }

    /** Rekap tanpa NIK, PIN, dan tanggal lahir. */
    public function ekspor(): StreamedResponse
    {
        $semua = $this->lulusanTahun((int) $this->tahun);
        $buku = new Spreadsheet;
        $tulis = function ($s, array $baris) {
            foreach ($baris as $i => $b) {
                foreach (array_values($b) as $k => $v) {
                    is_int($v) ? $s->setCellValue([$k + 1, $i + 1], $v) : $s->setCellValueExplicit([$k + 1, $i + 1], (string) $v, DataType::TYPE_STRING);
                }
            }
            $s->getStyle('1:1')->getFont()->setBold(true);
            foreach (range(1, count($baris[0])) as $k) {
                $s->getColumnDimensionByColumn($k)->setWidth(26);
            }
            $s->freezePane('A2');
        };
        $kepala = ['Gelombang', 'NIM', 'Nama', 'Program studi', 'Kelas', 'Jurusan', 'Tahap ijazah', 'PIN', 'Diterima', 'Sisa'];
        $baris = fn (Lulusan $l) => [$l->gelombang->nama, $l->nim, $l->nama, $l->prodi->nama_singkat, $l->prodi->kelas, $l->prodi->jurusan?->nama, $l->tahap->label(),
            $l->pin_hash ? 'Ada' : 'Belum', $l->tandaTerima?->diterima_at?->format('d/m/Y') ?? '', self::SISA[self::sisaLulusan($l)] ?? 'Selesai'];

        $tulis($buku->getActiveSheet()->setTitle('Lulusan'), [$kepala, ...$semua->map($baris)->all()]);
        $tulis($buku->createSheet()->setTitle('Belum selesai'), [$kepala, ...$semua->filter(fn ($l) => self::sisaLulusan($l) !== null)->map($baris)->values()->all()]);
        $gel = $semua->groupBy('gelombang_id')->map(fn ($b) => [$b[0]->gelombang->nama, $b[0]->gelombang->nomor_sk ?? '', Tanggal::indo($b[0]->gelombang->tanggal_lulus) ?? '',
            $b->count(), $b->where('tahap', TahapIjazah::Diterima)->count()])->values()->all();
        $tulis($buku->createSheet()->setTitle('Per gelombang'), [['Gelombang', 'Nomor SK', 'Tanggal lulus', 'Lulusan', 'Ijazah diterima'], ...$gel]);

        return response()->streamDownload(fn () => (new Xlsx($buku))->save('php://output'), "panada-rekap-{$this->tahun}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Arsip di server (tidak ikut dipangkas seperti cadangan harian). @return Collection<int, array{nama: string, mb: float, waktu: int}> */
    private function arsip(int $tahun): Collection
    {
        return collect(glob(config('panada.cadangan.arsip')."/{$tahun}/panada-*") ?: [])
            ->map(fn ($f) => ['nama' => basename($f), 'mb' => round(filesize($f) / 1048576, 1), 'waktu' => filemtime($f)])->sortByDesc('waktu')->values();
    }

    public function render()
    {
        $aktif = TahunAktif::ambil();
        $per = $this->lulusan()->join('gelombang_yudisium as g', 'g.id', '=', 'lulusan.gelombang_id')->toBase()
            ->selectRaw('YEAR(g.tanggal_lulus) t, count(*) n, sum(lulusan.tahap = ?) selesai', [TahapIjazah::Diterima->value])->groupBy('t')->get()->keyBy('t');
        $gelombang = GelombangYudisium::orderBy('tanggal_lulus')->get()->groupBy(fn ($g) => $g->tanggal_lulus->year);
        $daftarTahun = $gelombang->keys()->sortDesc()->values();
        if (! $daftarTahun->contains($this->tahun)) {
            $this->tahun = $daftarTahun->contains($aktif) ? $aktif : $daftarTahun->first();
        }

        $belum = $this->tahun ? $this->lulusanTahun($this->tahun)->map(fn ($l) => ['l' => $l, 's' => self::sisaLulusan($l)])->where('s', '!==', null)->values() : collect();

        return view('livewire.admin.tahun-data', [
            'aktif' => $aktif,
            'daftarTahun' => $daftarTahun,
            'gelombang' => $gelombang,
            'per' => $per,
            'jumlahSisa' => $belum->countBy('s'),
            'belum' => $belum->when(isset(self::SISA[$this->sisa]), fn ($c) => $c->where('s', $this->sisa))->values(),
            'arsip' => $this->tahun ? $this->arsip($this->tahun) : collect(),
            'boleh' => $this->petugas()->can('master.ubah'),
            'bolehProfil' => $this->petugas()->can('verifikasi.kelola'),
            'tautan' => collect([['dasbor.lihat', 'admin.dasbor', 'Dasbor'], ['alumni.data', 'admin.data-alumni', 'Data alumni'], ['status.lihat', 'admin.monitoring-tanda-terima', 'Tanda terima'], ['tracer.kelola', 'admin.tracer', 'Tracer study']])
                ->filter(fn ($t) => $this->petugas()->can($t[0])),
            'berikutnya' => ($daftarTahun->first() ?? 0) <= $aktif ? ($daftarTahun->first() ?? now()->year) + 1 : null,
        ]);
    }
}
