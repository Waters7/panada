<?php

namespace App\Services;

use App\Models\BukuAlumni;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Penandatangan;
use App\Models\Pengaturan;
use App\Support\Tanggal;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Buku alumni per angkatan (SPEC Modul 5): sampul → sambutan direktur (foto + nama) → daftar isi → halaman prodi,
 * 2 alumni per halaman (kartu memuat predikat & judul KTI; tanggal wisuda di kepala halaman), urut prodi, predikat (Pujian dulu), lalu nama A–Z (bawaan) atau NIM / urutan SK.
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
        $tahun = collect(GelombangYudisium::where(fn ($q) => $q->where('tanggal_sementara', false)->orHas('lulusan'))->selectRaw('distinct YEAR(tanggal_lulus) as t')->pluck('t'))
            ->merge($buku->keys())->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();

        $perGel = Lulusan::selectRaw('gelombang_id, count(*) as n')->groupBy('gelombang_id')->pluck('n', 'gelombang_id');

        // Buku berdasarkan wisuda: satu buku per gelombang wisuda bila tahun itu punya lebih dari satu wisuda.
        return $tahun->flatMap(function ($t) use ($jumlah, $buku, $perGel) {
            $semuaW = $this->wisudaTahun($t);
            if ($semuaW->count() <= 1) {
                return [['tahun' => $t, 'gel' => null, 'label' => "Lulusan {$t}", 'jumlah' => (int) ($jumlah[$t] ?? 0), 'buku' => $buku[$t] ?? null,
                    'tahunAkademik' => $semuaW->first()?->tahun_akademik, 'wisuda' => $semuaW->first() ? self::labelWisuda($semuaW->first()) : null]];
            }

            return $semuaW->map(fn ($w, $i) => ['tahun' => $t, 'gel' => $i + 1, 'label' => "Lulusan {$t} · Gelombang ".($i + 1),
                'jumlah' => (int) collect($w->ids)->sum(fn ($id) => $perGel[$id] ?? 0), 'buku' => $buku[$t] ?? null, 'tahunAkademik' => $w->tahun_akademik,
                'wisuda' => self::labelWisuda($w)])->all();
        });
    }

    /** Tautan ke buku gelombang lulusan ini. */
    public function urlBuku(Lulusan $l): string
    {
        $tahun = (int) $l->gelombang->tanggal_lulus->format('Y');
        $semuaW = $this->wisudaTahun($tahun);
        $i = $semuaW->search(fn ($w) => in_array($l->gelombang_id, $w->ids, true));

        return route('buku.baca', $semuaW->count() > 1 ? [$tahun, $i + 1] : [$tahun]);
    }

    /** Gelombang yudisium pada tahun itu, urut tanggal (gelombang ke-1, ke-2, …). @return Collection<int, GelombangYudisium> */
    public function gelombangTahun(int $tahun): Collection
    {
        return GelombangYudisium::whereYear('tanggal_lulus', $tahun)->orderBy('tanggal_lulus')->orderBy('id')->get();
    }

    /**
     * Gelombang wisuda pada tahun itu. Buku berdasarkan wisuda, bukan yudisium: gelombang yudisium
     * yang diwisuda pada tanggal yang sama digabung; yang belum dijadwalkan wisuda berdiri sendiri.
     *
     * @return Collection<int, object{ids: list<int>, tanggal_wisuda: ?CarbonInterface, tahun_akademik: string}>
     */
    public function wisudaTahun(int $tahun): Collection
    {
        return $this->gelombangTahun($tahun)
            ->groupBy(fn ($g) => $g->tanggal_wisuda ? 'w'.$g->tanggal_wisuda->format('Y-m-d') : 'g'.$g->id)
            ->map(fn ($gs) => (object) [
                'ids' => $gs->pluck('id')->all(),
                'tanggal_wisuda' => $gs->first()->tanggal_wisuda,
                'tahun_akademik' => $gs->pluck('tahun_akademik')->filter()->unique()->implode(' & '),
                'urut' => ($gs->first()->tanggal_wisuda ?? $gs->max('tanggal_lulus'))->format('Ymd').sprintf('%010d', $gs->min('id')),
            ])
            ->sortBy('urut')->values();
    }

    public static function labelWisuda(object $w): string
    {
        return 'Wisuda '.($w->tanggal_wisuda ? Tanggal::indo($w->tanggal_wisuda) : 'belum dijadwalkan');
    }

    public function judul(int $tahun): string
    {
        return BukuAlumni::where('tahun_lulus', $tahun)->value('judul') ?: "Buku Alumni Lulusan {$tahun}";
    }

    /** id gelombang yudisium => indeks gelombang wisuda (0, 1, …). @return array<int, int> */
    private function nomorWisuda(int $tahun): array
    {
        $nomor = [];
        foreach ($this->wisudaTahun($tahun) as $i => $w) {
            foreach ($w->ids as $id) {
                $nomor[$id] = $i;
            }
        }

        return $nomor;
    }

    /** Di setiap prodi: Pujian dulu, lalu Sangat Memuaskan, lalu sisanya. */
    public static function peringkatPredikat(?string $predikat): int
    {
        $p = Str::lower(trim((string) $predikat));

        return match (true) {
            str_contains($p, 'pujian') || str_contains($p, 'cum laude') => 0,
            str_contains($p, 'sangat memuaskan') => 1,
            default => 2,
        };
    }

    /** Alumni angkatan itu, urut prodi, predikat (Pujian → Sangat Memuaskan → lainnya), lalu kunci urutan. @return Collection<int, Lulusan> */
    public function alumni(int $tahun, string $urut = 'nama', ?array $gelombangIds = null): Collection
    {
        $nomorW = $this->nomorWisuda($tahun);
        $kunci = match ($urut) {
            'nim' => fn (Lulusan $l) => $l->nim,
            'sk' => fn (Lulusan $l) => sprintf('%s %010d', $l->gelombang->tanggal_lulus->format('Ymd'), $l->id),
            default => fn (Lulusan $l) => Str::of($l->nama)->ascii()->lower()->value(),
        };

        return Lulusan::with('prodi.jurusan', 'gelombang')
            ->whereHas('gelombang', fn ($q) => $q->whereYear('tanggal_lulus', $tahun))
            ->when($gelombangIds, fn ($q) => $q->whereIn('gelombang_id', $gelombangIds))
            ->get()
            ->sortBy([fn ($a, $b) => ($nomorW[$a->gelombang_id] ?? 0) <=> ($nomorW[$b->gelombang_id] ?? 0),
                fn ($a, $b) => $a->prodi->urutan <=> $b->prodi->urutan ?: strcmp($a->prodi->nama_singkat, $b->prodi->nama_singkat),
                fn ($a, $b) => self::peringkatPredikat($a->predikat) <=> self::peringkatPredikat($b->predikat),
                fn ($a, $b) => strcmp($kunci($a), $kunci($b))])
            ->values();
    }

    /** Berkas foto direktur untuk halaman sambutan (disk local, satu untuk semua buku). */
    public const FOTO_DIREKTUR = 'buku/foto-direktur.jpg';

    /**
     * Identitas direktur di halaman sambutan: nama dari pengaturan buku, bawaan penanda tangan direktur aktif di Data Master.
     *
     * @return array{nama: ?string, jabatan: string, foto: ?string}
     */
    public static function direktur(bool $untukCetak = false): array
    {
        $ada = \Storage::disk('local')->exists(self::FOTO_DIREKTUR);

        return [
            'nama' => Pengaturan::ambil('buku_direktur_nama') ?: Penandatangan::aktif('direktur', null, now())?->nama_gelar,
            'jabatan' => Pengaturan::ambil('buku_direktur_jabatan') ?: 'Direktur Poltekkes Kemenkes Manado',
            'foto' => $ada ? ($untukCetak ? \Storage::disk('local')->path(self::FOTO_DIREKTUR) : route('buku.foto-direktur', ['v' => \Storage::disk('local')->lastModified(self::FOTO_DIREKTUR)])) : null,
        ];
    }

    /**
     * Daftar halaman buku. Nomor halaman = indeks + 1.
     *
     * @return array{judul: string, tahun: int, sambutan: ?string, direktur: array{nama: ?string, jabatan: string, foto: ?string}, halaman: list<array>, daftar_isi: list<array{prodi: string, jurusan: string, halaman: int, jumlah: int}>, jumlah: int}
     */
    public function susun(int $tahun, string $urut = 'nama', bool $untukCetak = false, ?int $gel = null): array
    {
        $buku = BukuAlumni::where('tahun_lulus', $tahun)->first();
        $semuaW = $this->wisudaTahun($tahun);
        $wDipilih = $gel ? $semuaW->get($gel - 1) : null;
        $alumni = $this->alumni($tahun, $urut, $wDipilih?->ids);
        $nomorW = $this->nomorWisuda($tahun);

        // Halaman sambutan direktur selalu ada (foto + nama direktur), walau teksnya belum diisi.
        $halaman = [['jenis' => 'sampul'], ['jenis' => 'sambutan']];
        $iDaftar = count($halaman);
        $halaman[] = ['jenis' => 'daftar_isi'];
        $daftar = [];

        // Dipisah per gelombang wisuda (yudisium berbeda yang diwisuda bersama digabung), lalu per prodi.
        foreach ($alumni->groupBy(fn (Lulusan $l) => $nomorW[$l->gelombang_id] ?? 0) as $iW => $perGel) {
            $noGel = $iW + 1;
            $labelWisuda = self::labelWisuda($semuaW[$iW]);
            $labelGel = ($semuaW->count() > 1 ? "Gelombang {$noGel} · " : '').$labelWisuda;
            foreach ($perGel->groupBy('prodi_id') as $kelompok) {
                $p = $kelompok->first()->prodi;
                $kunci = $iW.'-'.$p->id;
                $daftar[] = ['prodi' => $p->nama_singkat, 'jurusan' => $p->jurusan->nama, 'gelombang' => $labelGel, 'gel_no' => $noGel, 'kunci' => $kunci, 'halaman' => count($halaman) + 1, 'jumlah' => $kelompok->count()];
                foreach ($kelompok->chunk(self::PER_HALAMAN) as $isi) {
                    $halaman[] = [
                        'jenis' => 'alumni',
                        'gelombang' => $semuaW->count() > 1 ? "Gelombang {$noGel}" : '',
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
            'judul' => ($buku?->judul ?: "Buku Alumni Lulusan {$tahun}").($wDipilih ? " · Gelombang {$gel}" : ''),
            'tahun' => $tahun,
            'gelombang' => $wDipilih ? "Gelombang {$gel} · ".self::labelWisuda($wDipilih) : ($semuaW->count() === 1 ? self::labelWisuda($semuaW[0]) : null),
            'tahunAkademik' => ($wDipilih ? collect([$wDipilih]) : $semuaW)->pluck('tahun_akademik')->filter()->unique()->implode(' & '),
            'sambutan' => $buku?->sambutan,
            'direktur' => self::direktur($untukCetak),
            'halaman' => $halaman,
            'daftar_isi' => $daftar,
            'jumlah' => $alumni->count(),
        ];
    }

    /** Isi satu kartu; tanggal lahir / email dikosongkan bila alumni memilih menyembunyikannya. */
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
            'predikat' => $l->predikat ?: '–',
            'wisuda' => $l->gelombang->tanggal_wisuda ? Tanggal::indo($l->gelombang->tanggal_wisuda) : 'belum dijadwalkan',
            'email' => $l->tampilkan_email && filled($l->email) ? $l->email : '–',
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
