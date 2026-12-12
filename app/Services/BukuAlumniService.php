<?php

namespace App\Services;

use App\Models\BukuAlumni;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Support\Tanggal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Buku alumni per angkatan (SPEC Modul 5): sampul → (sambutan) → daftar isi → halaman prodi,
 * 3 alumni per halaman, urut prodi lalu nama A–Z (bawaan) atau NIM / urutan SK.
 */
class BukuAlumniService
{
    public const PER_HALAMAN = 3;

    public const URUTAN = ['nama' => 'Nama A–Z', 'nim' => 'NIM', 'sk' => 'Urutan SK'];

    /** Angkatan di rak: tahun lulus dari gelombang yudisium, terbaru dulu. @return Collection<int, array{tahun: int, jumlah: int, buku: ?BukuAlumni}> */
    public function rak(): Collection
    {
        $jumlah = Lulusan::join('gelombang_yudisium as g', 'g.id', '=', 'lulusan.gelombang_id')
            ->selectRaw('YEAR(g.tanggal_lulus) as tahun, count(*) as n')->groupBy('tahun')->pluck('n', 'tahun');
        $buku = BukuAlumni::all()->keyBy('tahun_lulus');
        $tahun = collect(GelombangYudisium::selectRaw('distinct YEAR(tanggal_lulus) as t')->pluck('t'))
            ->merge($buku->keys())->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();

        return $tahun->map(fn ($t) => ['tahun' => $t, 'jumlah' => (int) ($jumlah[$t] ?? 0), 'buku' => $buku[$t] ?? null,
            'tahunAkademik' => GelombangYudisium::whereYear('tanggal_lulus', $t)->orderBy('tanggal_lulus')
                ->pluck('tahun_akademik')->filter()->unique()->implode(' & ')]);
    }

    public function judul(int $tahun): string
    {
        return BukuAlumni::where('tahun_lulus', $tahun)->value('judul') ?: "Buku Alumni Lulusan {$tahun}";
    }

    /** Alumni angkatan itu, urut prodi lalu kunci urutan. @return Collection<int, Lulusan> */
    public function alumni(int $tahun, string $urut = 'nama'): Collection
    {
        $kunci = match ($urut) {
            'nim' => fn (Lulusan $l) => $l->nim,
            'sk' => fn (Lulusan $l) => sprintf('%s %010d', $l->gelombang->tanggal_lulus->format('Ymd'), $l->id),
            default => fn (Lulusan $l) => Str::of($l->nama)->ascii()->lower()->value(),
        };

        return Lulusan::with('prodi.jurusan', 'gelombang')
            ->whereHas('gelombang', fn ($q) => $q->whereYear('tanggal_lulus', $tahun))
            ->get()
            ->sortBy([fn ($a, $b) => $a->gelombang->tanggal_lulus <=> $b->gelombang->tanggal_lulus,
                fn ($a, $b) => $a->prodi->urutan <=> $b->prodi->urutan ?: strcmp($a->prodi->nama_singkat, $b->prodi->nama_singkat),
                fn ($a, $b) => strcmp($kunci($a), $kunci($b))])
            ->values();
    }

    /**
     * Daftar halaman buku. Nomor halaman = indeks + 1.
     *
     * @return array{judul: string, tahun: int, sambutan: ?string, halaman: list<array>, daftar_isi: list<array{prodi: string, jurusan: string, halaman: int, jumlah: int}>, jumlah: int}
     */
    public function susun(int $tahun, string $urut = 'nama', bool $untukCetak = false): array
    {
        $buku = BukuAlumni::where('tahun_lulus', $tahun)->first();
        $alumni = $this->alumni($tahun, $urut);

        $halaman = [['jenis' => 'sampul']];
        if ($buku?->sambutan) {
            $halaman[] = ['jenis' => 'sambutan'];
        }
        $iDaftar = count($halaman);
        $halaman[] = ['jenis' => 'daftar_isi'];
        $daftar = [];

        // Dipisah per gelombang (urut tanggal yudisium), lalu per prodi.
        $noGel = 0;
        foreach ($alumni->groupBy('gelombang_id') as $perGel) {
            $g = $perGel->first()->gelombang;
            $labelGel = 'Gelombang '.(++$noGel).' · Yudisium '.Tanggal::indo($g->tanggal_lulus);
            foreach ($perGel->groupBy('prodi_id') as $kelompok) {
                $p = $kelompok->first()->prodi;
                $kunci = $g->id.'-'.$p->id;
                $daftar[] = ['prodi' => $p->nama_singkat, 'jurusan' => $p->jurusan->nama, 'gelombang' => $labelGel, 'gel_no' => $noGel, 'kunci' => $kunci, 'halaman' => count($halaman) + 1, 'jumlah' => $kelompok->count()];
                foreach ($kelompok->chunk(self::PER_HALAMAN) as $isi) {
                    $halaman[] = [
                        'jenis' => 'alumni',
                        'gelombang' => $labelGel,
                        'kunci' => $kunci,
                        'prodi' => $p->nama_singkat,
                        'prodi_id' => $p->id,
                        'jurusan' => $p->jurusan->nama,
                        'alumni' => $isi->values()->map(fn (Lulusan $l) => $this->kartu($l, $untukCetak))->all(),
                    ];
                }
            }
        }
        $halaman[$iDaftar]['isi'] = $daftar;
        if (! $untukCetak && count($halaman) % 2 === 1) {
            $halaman[] = ['jenis' => 'penutup'];      // tampilan dua halaman berdampingan
        }

        return [
            'judul' => $buku?->judul ?: "Buku Alumni Lulusan {$tahun}",
            'tahun' => $tahun,
            'tahunAkademik' => GelombangYudisium::whereYear('tanggal_lulus', $tahun)->orderBy('tanggal_lulus')
                ->pluck('tahun_akademik')->filter()->unique()->implode(' & '),
            'sambutan' => $buku?->sambutan,
            'halaman' => $halaman,
            'daftar_isi' => $daftar,
            'jumlah' => $alumni->count(),
        ];
    }

    /** Isi satu kartu; tanggal lahir dikosongkan bila alumni memilih menyembunyikannya. */
    public function kartu(Lulusan $l, bool $untukCetak = false): array
    {
        $tgl = $l->tampilkan_tgl_lahir ? Tanggal::indo($l->tanggalLahir()) : null;
        $foto = $l->foto_path && \Storage::disk('local')->exists($l->foto_path);

        return [
            'id' => $l->id,
            'nama' => $l->nama,
            'nim' => $l->nim,
            'prodi' => $l->prodi->nama_singkat,
            'lahir' => trim(($l->tempat_lahir ?: '').($tgl ? ', '.$tgl : ''), ', ') ?: '–',
            'yudisium' => Tanggal::indo($l->gelombang->tanggal_lulus),
            'wisuda' => $l->gelombang->tanggal_wisuda ? Tanggal::indo($l->gelombang->tanggal_wisuda) : 'belum dijadwalkan',
            'inisial' => self::inisial($l->nama),
            'foto' => $foto ? ($untukCetak ? storage_path('app/private/'.$l->foto_path) : route('buku.foto', $l)) : null,
        ];
    }

    public static function inisial(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];

        return mb_strtoupper(mb_substr($kata[0] ?? '', 0, 1).(count($kata) > 1 ? mb_substr(end($kata), 0, 1) : ''));
    }

    /** Alumni angkatan itu yang belum mengunggah pas foto (daftar pengingat). */
    public function tanpaFoto(int $tahun): Collection
    {
        return $this->alumni($tahun)->filter(fn ($l) => ! $l->foto_path)->values();
    }

    public function bolehDibaca(int $tahun): bool
    {
        $buku = BukuAlumni::where('tahun_lulus', $tahun)->first();

        // Buku yang ditandai belum terbit hanya untuk petugas.
        return ! $buku || $buku->terbit || auth('web')->check();
    }

    public static function tahunTerbaru(): ?int
    {
        return ($t = GelombangYudisium::max(DB::raw('YEAR(tanggal_lulus)'))) ? (int) $t : null;
    }
}
