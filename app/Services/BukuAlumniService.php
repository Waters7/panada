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
 * 2 alumni per halaman (kartu memuat judul KTI; tanggal wisuda di kepala halaman), urut prodi lalu nama A–Z (bawaan) atau NIM / urutan SK.
 */
class BukuAlumniService
{
    public const PER_HALAMAN = 2;

    public const URUTAN = ['nama' => 'Nama A–Z', 'nim' => 'NIM', 'sk' => 'Urutan SK'];

    /** Angkatan di rak: tahun lulus dari gelombang yudisium, terbaru dulu. @return Collection<int, array{tahun: int, jumlah: int, buku: ?BukuAlumni}> */
    public function rak(): Collection
    {
        $jumlah = Lulusan::join('gelombang_yudisium as g', 'g.id', '=', 'lulusan.gelombang_id')
            ->selectRaw('YEAR(g.tanggal_lulus) as tahun, count(*) as n')->groupBy('tahun')->pluck('n', 'tahun');
        $buku = BukuAlumni::all()->keyBy('tahun_lulus');
        $tahun = collect(GelombangYudisium::selectRaw('distinct YEAR(tanggal_lulus) as t')->pluck('t'))
            ->merge($buku->keys())->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();

        $perGel = Lulusan::selectRaw('gelombang_id, count(*) as n')->groupBy('gelombang_id')->pluck('n', 'gelombang_id');

        // Satu buku per gelombang bila tahun itu punya lebih dari satu gelombang.
        return $tahun->flatMap(function ($t) use ($jumlah, $buku, $perGel) {
            $gels = $this->gelombangTahun($t);
            if ($gels->count() <= 1) {
                return [['tahun' => $t, 'gel' => null, 'label' => "Lulusan {$t}", 'jumlah' => (int) ($jumlah[$t] ?? 0), 'buku' => $buku[$t] ?? null,
                    'tahunAkademik' => $gels->first()?->tahun_akademik, 'yudisium' => null]];
            }

            return $gels->values()->map(fn ($g, $i) => ['tahun' => $t, 'gel' => $i + 1, 'label' => "Lulusan {$t} · Gelombang ".($i + 1),
                'jumlah' => (int) ($perGel[$g->id] ?? 0), 'buku' => $buku[$t] ?? null, 'tahunAkademik' => $g->tahun_akademik,
                'yudisium' => Tanggal::indo($g->tanggal_lulus)])->all();
        });
    }

    /** Tautan ke buku gelombang lulusan ini. */
    public function urlBuku(Lulusan $l): string
    {
        $tahun = (int) $l->gelombang->tanggal_lulus->format('Y');
        $gels = $this->gelombangTahun($tahun)->pluck('id')->values();

        return route('buku.baca', $gels->count() > 1 ? [$tahun, $gels->search($l->gelombang_id) + 1] : [$tahun]);
    }

    /** Gelombang yudisium pada tahun itu, urut tanggal (gelombang ke-1, ke-2, …). @return Collection<int, GelombangYudisium> */
    public function gelombangTahun(int $tahun): Collection
    {
        return GelombangYudisium::whereYear('tanggal_lulus', $tahun)->orderBy('tanggal_lulus')->orderBy('id')->get();
    }

    public function judul(int $tahun): string
    {
        return BukuAlumni::where('tahun_lulus', $tahun)->value('judul') ?: "Buku Alumni Lulusan {$tahun}";
    }

    /** Alumni angkatan itu, urut prodi lalu kunci urutan. @return Collection<int, Lulusan> */
    public function alumni(int $tahun, string $urut = 'nama', ?int $gelombangId = null): Collection
    {
        $kunci = match ($urut) {
            'nim' => fn (Lulusan $l) => $l->nim,
            'sk' => fn (Lulusan $l) => sprintf('%s %010d', $l->gelombang->tanggal_lulus->format('Ymd'), $l->id),
            default => fn (Lulusan $l) => Str::of($l->nama)->ascii()->lower()->value(),
        };

        return Lulusan::with('prodi.jurusan', 'gelombang')
            ->whereHas('gelombang', fn ($q) => $q->whereYear('tanggal_lulus', $tahun))
            ->when($gelombangId, fn ($q) => $q->where('gelombang_id', $gelombangId))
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
    public function susun(int $tahun, string $urut = 'nama', bool $untukCetak = false, ?int $gel = null): array
    {
        $buku = BukuAlumni::where('tahun_lulus', $tahun)->first();
        $semuaGel = $this->gelombangTahun($tahun);
        $gelDipilih = $gel ? $semuaGel->values()->get($gel - 1) : null;
        $alumni = $this->alumni($tahun, $urut, $gelDipilih?->id);

        $halaman = [['jenis' => 'sampul']];
        if ($buku?->sambutan) {
            $halaman[] = ['jenis' => 'sambutan'];
        }
        $iDaftar = count($halaman);
        $halaman[] = ['jenis' => 'daftar_isi'];
        $daftar = [];

        // Dipisah per gelombang (urut tanggal yudisium), lalu per prodi.
        $nomorGel = $semuaGel->values()->mapWithKeys(fn ($g, $i) => [$g->id => $i + 1]);
        foreach ($alumni->groupBy('gelombang_id') as $perGel) {
            $g = $perGel->first()->gelombang;
            $noGel = $nomorGel[$g->id] ?? 1;
            $labelGel = ($semuaGel->count() > 1 ? "Gelombang {$noGel} · " : '').'Yudisium '.Tanggal::indo($g->tanggal_lulus);
            $labelWisuda = 'Wisuda '.($g->tanggal_wisuda ? Tanggal::indo($g->tanggal_wisuda) : 'belum dijadwalkan');
            foreach ($perGel->groupBy('prodi_id') as $kelompok) {
                $p = $kelompok->first()->prodi;
                $kunci = $g->id.'-'.$p->id;
                $daftar[] = ['prodi' => $p->nama_singkat, 'jurusan' => $p->jurusan->nama, 'gelombang' => $labelGel, 'gel_no' => $noGel, 'kunci' => $kunci, 'halaman' => count($halaman) + 1, 'jumlah' => $kelompok->count()];
                foreach ($kelompok->chunk(self::PER_HALAMAN) as $isi) {
                    $halaman[] = [
                        'jenis' => 'alumni',
                        'gelombang' => $labelGel,
                        'wisuda' => $labelWisuda,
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
            'judul' => ($buku?->judul ?: "Buku Alumni Lulusan {$tahun}").($gelDipilih ? " · Gelombang {$gel}" : ''),
            'tahun' => $tahun,
            'gelombang' => $gelDipilih ? "Gelombang {$gel} · Yudisium ".Tanggal::indo($gelDipilih->tanggal_lulus) : null,
            'tahunAkademik' => ($gelDipilih ? collect([$gelDipilih]) : $semuaGel)->pluck('tahun_akademik')->filter()->unique()->implode(' & '),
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
            'judul' => $l->judul_tugas_akhir,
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
