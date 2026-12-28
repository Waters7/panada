<?php

namespace App\Services;

use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Penandatangan;
use App\Models\SumpahAcara;
use App\Models\SumpahPeserta;
use App\Support\Tanggal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Naskah sumpah/janji profesi per peserta, satu halaman 8,5 × 13 inci, mengikuti naskah resmi
 * 7 Desember 2026 (bingkai, logo, isi, blok tanda tangan). Posisi dalam pt dari tepi bawah seperti PDF sumbernya.
 */
class SumpahNaskahPdf
{
    /** Ikrar per agama, disalin dari naskah resmi. Agama lain belum punya naskah: pesertanya dilewati. */
    public const IKRAR = [
        'Islam' => ['sumpah', 'Demi Allah, saya bersumpah', 'Semoga Allah memberikan saya kekuatan.'],
        'Kristen' => ['janji', 'Demi Tuhan, saya berjanji', 'Kiranya Tuhan menolong saya.'],
        'Katolik' => ['janji', 'Demi Tuhan, saya berjanji', 'Kiranya Tuhan menolong saya.'],
        'Hindu' => ['sumpah', 'Om Attah Parama Wisesa, saya bersumpah', 'Om shanti shanti shanti om.'],
    ];

    public const POIN = [
        'Akan mengabdikan ilmu saya dengan jujur dan adil sejalan dengan profesi saya',
        'Akan mengabdikan diri saya dalam pelayanan kesehatan tanpa membedakan agama, pangkat, suku dan bangsa',
        'Tidak akan menceritakan kepada siapa pun dan menjaga segala rahasia yang berhubungan dengan tugas saya kecuali jika diminta pengadilan untuk keperluan kesaksian',
        'Akan menghormati, membina kerja sama, keutuhan dan kesetiakawanan dengan teman sejawat',
        'Akan menjaga martabat dan menghormati keluhuran profesi serta profesi lain dengan terus-menerus mengembangkan diri untuk mengikuti kemajuan ilmu pengetahuan dan teknologi',
    ];

    private const TINGGI = 936;   // pt

    private const PT = 25.4 / 72; // pt → mm

    private string $huruf = 'dejavuserif';

    /** "Protestan" ditulis sebagai Kristen di naskah. */
    public static function agama(?string $agama): ?string
    {
        $a = ucfirst(strtolower(trim((string) $agama)));

        return $a === 'Protestan' ? 'Kristen' : ($a ?: null);
    }

    /**
     * Isian naskah satu gelombang: format milik gelombang itu sendiri, sehingga cetak ulang tidak berubah oleh gelombang lain.
     * Tanggal sumpah = tanggal sumpah gelombang (bila diisi) atau tanggal yudisium; nomor surat per agama dari gelombang.
     */
    public static function konteksGelombang(GelombangYudisium $g, bool $draf = false): array
    {
        $k = ['tanggal' => $g->tanggal_sumpah ?? $g->tanggal_lulus, 'nomor' => $g->nomor_sumpah ?? [], 'pejabat' => null,
            'tanpa_tanggal' => $g->tanggal_sementara && ! $g->tanggal_sumpah,
            'judul' => ($draf ? 'DRAF ' : '')."Naskah Sumpah/Janji Profesi - {$g->nama}"] + self::saksi(FormatSumprof::untuk($g));

        return $draf ? ['nomor' => [], 'ttd_rohaniwan' => [], 'ttd_direktur' => null, 'draf' => true] + $k : $k;
    }

    /** @return array{format: array, rohaniwan: array<string, string>, ttd_rohaniwan: array<string, string>, ttd_direktur: ?string} */
    private static function saksi(array $format): array
    {
        return ['format' => $format, 'rohaniwan' => array_filter(array_map(fn ($r) => $r['nama'], $format['rohaniwan'])),
            'ttd_rohaniwan' => array_filter(array_map(fn ($r) => $r['ttd'], $format['rohaniwan'])), 'ttd_direktur' => $format['ttd_direktur'] ?? null];
    }

    /** Acara: rohaniwan acara (bila diisi) menimpa format gelombang tiap peserta. */
    public static function konteksAcara(SumpahAcara $a): array
    {
        return ['tanggal' => $a->waktu, 'nomor' => $a->nomor_naskah ?? [], 'pejabat' => $a->pejabat, 'judul' => "Naskah Sumpah/Janji Profesi - {$a->nama}",
            'rohaniwan' => array_filter($a->rohaniawan ?? []), 'ttd_rohaniwan' => array_filter($a->rohaniawan_ttd ?? []),
            'per_gelombang' => GelombangYudisium::whereIn('id', Lulusan::whereIn('id', $a->peserta()->select('lulusan_id'))->select('gelombang_id'))->get()
                ->mapWithKeys(fn ($g) => [$g->id => self::saksi(FormatSumprof::untuk($g))])->all()];
    }

    /** Konteks untuk satu lulusan (pada acara, format mengikuti gelombang lulusan itu). */
    private static function konteksLulusan(array $k, Lulusan $l): array
    {
        if (! $s = $k['per_gelombang'][$l->gelombang_id] ?? null) {
            return $k;
        }

        return ['rohaniwan' => $k['rohaniwan'] + $s['rohaniwan'],
            'ttd_rohaniwan' => $k['ttd_rohaniwan'] + array_diff_key($s['ttd_rohaniwan'], $k['rohaniwan'])] + $k + $s;
    }

    /** Nomor surat sumpah/janji profesi: satu nomor per agama (bukan per organisasi profesi), '' bila belum diisi. */
    public static function nomor(array $k, ?string $agama): string
    {
        return trim((string) ($k['nomor'][self::agama($agama)] ?? ''));
    }

    /**
     * Isian nomor per agama → nomor lengkap PP.07.02/F.XXX/{no surat}/{tahun surat}.
     * Petugas cukup mengetik nomor suratnya (mis. 3752); isian yang sudah lengkap dibiarkan.
     *
     * @param  array<string, ?string>  $isian
     * @return array<string, string>
     */
    public static function susunNomor(array $isian, int $tahun): array
    {
        return collect($isian)->only(array_keys(self::IKRAR))->map(fn ($n) => trim((string) $n))->filter(fn ($n) => $n !== '')
            ->map(fn ($n) => ctype_digit($n) ? "PP.07.02/F.XXX/{$n}/{$tahun}" : $n)->all();
    }

    /** Alasan lulusan belum bisa dicetak, atau null bila siap. */
    public static function kendalaLulusan(Lulusan $l, array $k): ?string
    {
        $agama = self::agama($l->agama);
        $k = self::konteksLulusan($k, $l);

        return match (true) {
            $k['tanpa_tanggal'] ?? false => 'tanggal yudisium belum ditetapkan',
            ! $agama => 'agama belum diisi',
            ! isset(self::IKRAR[$agama]) => "naskah agama {$agama} belum tersedia",
            ! FormatSumprof::prodi($k['format'], $l->prodi_id) => 'profesi/organisasi profesi prodi belum diatur di Pengaturan format atau Data Master',
            ! ($k['rohaniwan'][$agama] ?? null) && ! ($k['draf'] ?? false) => "rohaniwan {$agama} belum diisi di Pengaturan format",
            default => null,
        };
    }

    public static function kendala(SumpahPeserta $p, SumpahAcara $a): ?string
    {
        return self::kendalaLulusan($p->lulusan, self::konteksAcara($a));
    }

    /** @return Collection<int, Lulusan> lulusan gelombang yang prodinya bersumpah profesi (punya organisasi profesi), urut prodi, agama, nama */
    public function lulusanGelombang(GelombangYudisium $g, ?int $prodiId = null, ?string $agama = null, ?int $lulusanId = null): Collection
    {
        return Lulusan::with('prodi')->where('gelombang_id', $g->id)
            ->whereIn('prodi_id', FormatSumprof::prodiIds(FormatSumprof::untuk($g)))
            ->when($prodiId, fn ($q) => $q->where('prodi_id', $prodiId))
            ->when($lulusanId, fn ($q) => $q->whereKey($lulusanId))
            ->get()
            ->when($agama, fn ($c) => $c->filter(fn ($l) => self::agama($l->agama) === $agama))
            ->sortBy([
                fn ($x, $y) => $x->prodi->urutan <=> $y->prodi->urutan,
                fn ($x, $y) => strcmp((string) self::agama($x->agama), (string) self::agama($y->agama)),
                fn ($x, $y) => strcmp($x->nama, $y->nama),
            ])->values();
    }

    /** $draf: nomor surat dikosongkan sesuai format, bertanda DRAF, tanpa gambar tanda tangan. */
    public function buatGelombang(GelombangYudisium $g, ?int $prodiId = null, ?string $agama = null, ?int $lulusanId = null, bool $draf = false): string
    {
        return $this->cetak($this->lulusanGelombang($g, $prodiId, $agama, $lulusanId), self::konteksGelombang($g, $draf));
    }

    /** @return Collection<int, SumpahPeserta> peserta urut prodi, agama, nama */
    public function peserta(SumpahAcara $a, ?int $prodiId = null, ?string $agama = null, ?int $pesertaId = null): Collection
    {
        return $a->peserta()->with('lulusan.prodi')->get()
            ->when($pesertaId, fn ($c) => $c->where('id', $pesertaId))
            ->when($prodiId, fn ($c) => $c->filter(fn ($p) => $p->lulusan->prodi_id === $prodiId))
            ->when($agama, fn ($c) => $c->filter(fn ($p) => self::agama($p->lulusan->agama) === $agama))
            ->sortBy([
                fn ($x, $y) => $x->lulusan->prodi->urutan <=> $y->lulusan->prodi->urutan,
                fn ($x, $y) => strcmp((string) self::agama($x->lulusan->agama), (string) self::agama($y->lulusan->agama)),
                fn ($x, $y) => strcmp($x->lulusan->nama, $y->lulusan->nama),
            ])->values();
    }

    public function buat(SumpahAcara $a, ?int $prodiId = null, ?string $agama = null, ?int $pesertaId = null): string
    {
        return $this->cetak($this->peserta($a, $prodiId, $agama, $pesertaId)->pluck('lulusan'), self::konteksAcara($a));
    }

    /** @param Collection<int, Lulusan> $lulusan */
    private function cetak(Collection $lulusan, array $k): string
    {
        $siap = $lulusan->filter(fn ($l) => self::kendalaLulusan($l, $k) === null);
        abort_if($siap->isEmpty(), 422, 'Tidak ada lulusan yang naskahnya siap dicetak. Periksa agama, profesi prodi, dan rohaniwan di Pengaturan format.');

        $m = $this->mpdf();
        $m->SetTitle($k['judul']);
        if ($k['draf'] ?? false) {
            $m->SetWatermarkText('DRAF', 0.08);
            $m->showWatermarkText = true;
        }
        $direktur = Penandatangan::aktif('direktur', null, $k['tanggal']);
        foreach ($siap as $l) {
            $this->halaman($m, self::konteksLulusan($k, $l), $l, $direktur);
        }

        return $m->Output('', 'S');
    }

    private function mpdf(): Mpdf
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $cfg = ['format' => [612 * self::PT, self::TINGGI * self::PT], 'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0,
            'margin_bottom' => 0, 'margin_header' => 0, 'margin_footer' => 0, 'tempDir' => $tmp, 'shrink_tables_to_fit' => 0,
            'autoPageBreak' => false];

        // Bookman Old Style seperti naskah resmi bila berkasnya dipasang di server (tidak ikut repositori).
        $dir = config('panada.font_naskah_dir');
        if ($dir && is_file("{$dir}/BOOKOS.TTF") && is_file("{$dir}/BOOKOSB.TTF")) {
            $cfg['fontDir'] = array_merge((new ConfigVariables)->getDefaults()['fontDir'], [$dir]);
            $cfg['fontdata'] = (new FontVariables)->getDefaults()['fontdata'] + ['bookman' => ['R' => 'BOOKOS.TTF', 'B' => 'BOOKOSB.TTF']];
            $this->huruf = 'bookman';
        }
        $cfg['default_font'] = $this->huruf;

        return new Mpdf($cfg);
    }

    private function halaman(Mpdf $m, array $k, Lulusan $l, ?Penandatangan $direktur): void
    {
        $agama = self::agama($l->agama);
        [$jenis, $pembuka, $penutup] = self::IKRAR[$agama];
        $Jenis = ucfirst($jenis);
        ['judul' => $judul, 'profesi' => $profesi, 'op' => $op] = FormatSumprof::prodi($k['format'], $l->prodi_id);
        $e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES);
        $sumber = resource_path('sumpah');

        $m->AddPage();
        $this->gambar($m, "{$sumber}/bingkai.jpg", 0, 12, 612, 912);
        $this->gambar($m, "{$sumber}/logo-kemenkes.png", 124, 791, 150, 40.9);
        $this->gambar($m, "{$sumber}/logo-tengah.png", 283, 792, 44, 44);
        $this->gambar($m, "{$sumber}/logo-bib.png", 338, 794.9, 151, 38.18);

        // Judul & nomor
        $this->baris($m, 'NASKAH '.strtoupper($jenis), 0, 775, 612, 14, true);
        $this->baris($m, $e($judul), 0, 756, 612, 14, true);
        // Nomor belum ada: format tetap tercetak dengan tempat kosong untuk nomor surat.
        $nomor = self::nomor($k, $agama);
        $this->baris($m, 'Nomor: '.($nomor !== '' ? $e($nomor) : 'PP.07.02/F.XXX/'.str_repeat('&nbsp;', 14).'/'.$k['tanggal']->format('Y')), 0, 738, 612, 10.3);

        // Isi (menyusut otomatis bila nama profesi/OP panjang, agar tidak menabrak blok tanda tangan)
        $poin = collect(self::POIN)->map(fn ($t, $i) => '<tr><td style="width: 17pt; vertical-align: top; padding: 0 0 2pt 0;">'.($i + 1).'.</td>'
            .'<td style="vertical-align: top; padding: 0 0 2pt 0;">'.$t.'</td></tr>')->implode('');
        $isi = '<div style="font-family: '.$this->huruf.'; font-size: 10.8pt; line-height: 14.4pt; color: #000;">'
            .'<p style="margin: 0; text-align: justify;">Dengan memanjatkan syukur ke hadirat Tuhan Yang Maha Esa, atas segala Rahmat dan Karunia-Nya, pada '
            .Tanggal::kalimat($k['tanggal']).", saya mengucapkan {$jenis} Profesi ".$e($profesi)
            .' yang dipandu oleh Direktur Politeknik Kesehatan Kemenkes Manado dan disaksikan oleh perwakilan '.$e($op['nama']).' ('.$e($op['singkatan']).')'
            ." Provinsi Sulawesi Utara bersama Rohaniwan Agama {$agama}, dengan pernyataan sebagai berikut:</p>"
            ."<p style=\"margin: 7pt 0 0 0;\">“{$pembuka}”</p>"
            .'<p style="margin: 2pt 0 2pt 0;">Bahwa saya:</p>'
            .'<table cellspacing="0" cellpadding="0" style="width: 100%; font-size: 10.8pt; line-height: 14.4pt; border-collapse: collapse;">'.$poin.'</table>'
            ."<p style=\"margin: 4pt 0 0 0; text-align: justify;\">{$Jenis} Profesi ini saya ikrarkan dengan sungguh-sungguh dengan mempertaruhkan kehormatan profesi saya. {$penutup}</p>"
            .'</div>';
        $atas = self::TINGGI - 684.2 - 10.8;
        $m->WriteFixedPosHTML($isi, 64 * self::PT, $atas * self::PT, 484 * self::PT, (self::TINGGI - 342 - $atas) * self::PT, 'auto');

        // Blok tanda tangan
        $this->baris($m, 'Manado, '.Tanggal::indo($k['tanggal']), 0, 327, 612, 10.1);
        $this->baris($m, "Pengambil {$Jenis} Profesi", 80, 302, 194, 10.1, true);
        $this->baris($m, 'Direktur Poltekkes Kemenkes Manado', 80, 288, 194, 10.1);
        $this->baris($m, 'Yang '.($jenis === 'sumpah' ? 'bersumpah' : 'berjanji'), 338, 302, 194, 10.1, true);
        $this->garis($m, 80, 274, 229);
        $this->garis($m, 338, 532, 229);
        $this->baris($m, $e($direktur?->nama_gelar ?? $k['pejabat']), 80, 214, 194, 10.3, true);
        if ($direktur?->nip) {
            $this->baris($m, 'NIP. '.preg_replace('/\D/', '', $direktur->nip), 80, 199, 194, 10.1);
        }
        $this->baris($m, $e($l->nama), 338, 214, 194, 10.3, true);
        $this->baris($m, 'NIM. '.$e($l->nim), 338, 199, 194, 10.1);

        $this->baris($m, 'Saksi-saksi', 0, 167, 612, 10.1, true);
        $this->baris($m, 'Perwakilan '.$e($op['singkatan']).' Provinsi Sulawesi Utara', 40, 150, 274, 10.1);
        $this->baris($m, "Rohaniwan {$agama}", 338, 150, 194, 10.1);
        $this->garis($m, 86, 268, 104);
        $this->garis($m, 344, 526, 104);
        $this->ttd($m, ($k['draf'] ?? false) ? null : $op['ttd'], 177);
        $this->ttd($m, $k['ttd_rohaniwan'][$agama] ?? null, 435);
        $this->ttd($m, $k['ttd_direktur'], 177, 232);   // tanda tangan direktur di atas garis namanya (khusus naskah sumprof)
        if ($op['wakil']) {
            $this->baris($m, $e($op['wakil']), 80, 89, 194, 10.1, true);
        }
        $this->baris($m, $e($k['rohaniwan'][$agama] ?? ''), 338, 89, 194, 10.1, true);
    }

    /** Satu baris teks rata tengah pada kotak [x, x+w], garis dasar di $dasar (pt dari bawah); menyusut bila terlalu panjang. */
    private function baris(Mpdf $m, string $html, float $x, float $dasar, float $w, float $ukuran, bool $tebal = false): void
    {
        $atas = self::TINGGI - $dasar - $ukuran * 0.97;
        $m->WriteFixedPosHTML('<div style="font-family: '.$this->huruf.'; font-size: '.$ukuran.'pt; line-height: '.($ukuran * 1.2).'pt; text-align: center; '
            .($tebal ? 'font-weight: bold; ' : '').'white-space: nowrap; color: #000;">'.$html.'</div>',
            $x * self::PT, $atas * self::PT, $w * self::PT, $ukuran * 1.25 * self::PT, 'auto');
    }

    private function garis(Mpdf $m, float $x1, float $x2, float $y): void
    {
        $m->SetLineWidth(0.45 * self::PT);
        $m->SetDrawColor(0, 0, 0);
        $m->Line($x1 * self::PT, (self::TINGGI - $y) * self::PT, $x2 * self::PT, (self::TINGGI - $y) * self::PT);
    }

    /** Gambar dengan sudut kiri bawah (x, y) dalam pt dari bawah. */
    private function gambar(Mpdf $m, string $berkas, float $x, float $y, float $w, float $h): void
    {
        $m->Image($berkas, $x * self::PT, (self::TINGGI - $y - $h) * self::PT, $w * self::PT, $h * self::PT, '', '', true, false);
    }

    /** Tanda tangan (PNG transparan) di atas garis saksi: alas y=96, tinggi ≤52 pt, lebar ≤150 pt, tengah di $tengah. */
    private function ttd(Mpdf $m, ?string $path, float $tengah, float $alas = 96): void
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return;
        }
        $berkas = Storage::disk('local')->path($path);
        [$w, $h] = getimagesize($berkas) ?: [0, 0];
        if (! $w || ! $h) {
            return;
        }
        $lebar = min(150, 52 * $w / $h);
        $tinggi = $lebar * $h / $w;
        $this->gambar($m, $berkas, $tengah - $lebar / 2, $alas, $lebar, $tinggi);
    }
}
