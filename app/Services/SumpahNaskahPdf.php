<?php

namespace App\Services;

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

    /** Alasan peserta belum bisa dicetak, atau null bila siap. */
    public static function kendala(SumpahPeserta $p, SumpahAcara $a): ?string
    {
        $l = $p->lulusan;
        $agama = self::agama($l->agama);

        return match (true) {
            ! $agama => 'agama belum diisi',
            ! isset(self::IKRAR[$agama]) => "naskah agama {$agama} belum tersedia",
            ! $l->prodi->organisasi_profesi_id || ! $l->prodi->sumpah_profesi => 'profesi/organisasi profesi prodi belum diatur di Data Master',
            ! ($a->rohaniawan[$agama] ?? null) => "rohaniwan {$agama} belum diisi",
            default => null,
        };
    }

    /** @return Collection<int, SumpahPeserta> peserta urut prodi, agama, nama */
    public function peserta(SumpahAcara $a, ?int $prodiId = null, ?string $agama = null, ?int $pesertaId = null): Collection
    {
        return $a->peserta()->with('lulusan.prodi.organisasiProfesi')->get()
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
        $siap = $this->peserta($a, $prodiId, $agama, $pesertaId)->filter(fn ($p) => self::kendala($p, $a) === null);
        abort_if($siap->isEmpty(), 422, 'Tidak ada peserta yang naskahnya siap dicetak. Periksa agama, profesi prodi, dan rohaniwan.');

        $m = $this->mpdf();
        $m->SetTitle("Naskah Sumpah/Janji Profesi - {$a->nama}");
        $direktur = Penandatangan::aktif('direktur', null, $a->waktu);
        foreach ($siap as $p) {
            $this->halaman($m, $a, $p, $direktur);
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

    private function halaman(Mpdf $m, SumpahAcara $a, SumpahPeserta $p, ?Penandatangan $direktur): void
    {
        $l = $p->lulusan;
        $agama = self::agama($l->agama);
        [$jenis, $pembuka, $penutup] = self::IKRAR[$agama];
        $Jenis = ucfirst($jenis);
        $op = $l->prodi->organisasiProfesi;
        $e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES);
        $sumber = resource_path('sumpah');

        $m->AddPage();
        $this->gambar($m, "{$sumber}/bingkai.jpg", 0, 12, 612, 912);
        $this->gambar($m, "{$sumber}/logo-kemenkes.png", 124, 791, 150, 40.9);
        $this->gambar($m, "{$sumber}/logo-tengah.png", 283, 792, 44, 44);
        $this->gambar($m, "{$sumber}/logo-bib.png", 338, 794.9, 151, 38.18);

        // Judul & nomor
        $this->baris($m, 'NASKAH '.strtoupper($jenis), 0, 775, 612, 14, true);
        $this->baris($m, $e($l->prodi->sumpah_judul ?: strtoupper($l->prodi->sumpah_profesi)), 0, 756, 612, 14, true);
        $nomor = trim((string) ($a->nomor_naskah[$op->singkatan] ?? ''));
        $this->baris($m, 'Nomor:'.($nomor !== '' ? ' '.$e($nomor) : ''), 0, 738, 612, 10.3);

        // Isi (menyusut otomatis bila nama profesi/OP panjang, agar tidak menabrak blok tanda tangan)
        $poin = collect(self::POIN)->map(fn ($t, $i) => '<tr><td style="width: 17pt; vertical-align: top; padding: 0 0 2pt 0;">'.($i + 1).'.</td>'
            .'<td style="vertical-align: top; padding: 0 0 2pt 0;">'.$t.'</td></tr>')->implode('');
        $isi = '<div style="font-family: '.$this->huruf.'; font-size: 10.8pt; line-height: 14.4pt; color: #000;">'
            .'<p style="margin: 0; text-align: justify;">Dengan memanjatkan syukur ke hadirat Tuhan Yang Maha Esa, atas segala Rahmat dan Karunia-Nya, pada '
            .Tanggal::kalimat($a->waktu).", saya mengucapkan {$jenis} Profesi ".$e($l->prodi->sumpah_profesi)
            .' yang dipandu oleh Direktur Politeknik Kesehatan Kemenkes Manado dan disaksikan oleh perwakilan '.$e($op->nama).' ('.$e($op->singkatan).')'
            ." Provinsi Sulawesi Utara bersama Rohaniwan Agama {$agama}, dengan pernyataan sebagai berikut:</p>"
            ."<p style=\"margin: 7pt 0 0 0;\">“{$pembuka}”</p>"
            .'<p style="margin: 2pt 0 2pt 0;">Bahwa saya:</p>'
            .'<table cellspacing="0" cellpadding="0" style="width: 100%; font-size: 10.8pt; line-height: 14.4pt; border-collapse: collapse;">'.$poin.'</table>'
            ."<p style=\"margin: 4pt 0 0 0; text-align: justify;\">{$Jenis} Profesi ini saya ikrarkan dengan sungguh-sungguh dengan mempertaruhkan kehormatan profesi saya. {$penutup}</p>"
            .'</div>';
        $atas = self::TINGGI - 684.2 - 10.8;
        $m->WriteFixedPosHTML($isi, 64 * self::PT, $atas * self::PT, 484 * self::PT, (self::TINGGI - 342 - $atas) * self::PT, 'auto');

        // Blok tanda tangan
        $this->baris($m, 'Manado, '.Tanggal::indo($a->waktu), 0, 327, 612, 10.1);
        $this->baris($m, "Pengambil {$Jenis} Profesi", 80, 302, 194, 10.1, true);
        $this->baris($m, 'Direktur Poltekkes Kemenkes Manado', 80, 288, 194, 10.1);
        $this->baris($m, 'Yang '.($jenis === 'sumpah' ? 'bersumpah' : 'berjanji'), 338, 302, 194, 10.1, true);
        $this->garis($m, 80, 274, 229);
        $this->garis($m, 338, 532, 229);
        $this->baris($m, $e($direktur?->nama_gelar ?? $a->pejabat), 80, 214, 194, 10.3, true);
        if ($direktur?->nip) {
            $this->baris($m, 'NIP. '.preg_replace('/\D/', '', $direktur->nip), 80, 199, 194, 10.1);
        }
        $this->baris($m, $e($l->nama), 338, 214, 194, 10.3, true);
        $this->baris($m, 'NIM. '.$e($l->nim), 338, 199, 194, 10.1);

        $this->baris($m, 'Saksi-saksi', 0, 167, 612, 10.1, true);
        $this->baris($m, 'Perwakilan '.$e($op->singkatan).' Provinsi Sulawesi Utara', 40, 150, 274, 10.1);
        $this->baris($m, "Rohaniwan {$agama}", 338, 150, 194, 10.1);
        $this->garis($m, 86, 268, 104);
        $this->garis($m, 344, 526, 104);
        $this->ttd($m, $op->ttd_path, 177);
        $this->ttd($m, $a->rohaniawan_ttd[$agama] ?? null, 435);
        if ($op->wakil_nama) {
            $this->baris($m, $e($op->wakil_nama), 80, 89, 194, 10.1, true);
        }
        $this->baris($m, $e($a->rohaniawan[$agama]), 338, 89, 194, 10.1, true);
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
    private function ttd(Mpdf $m, ?string $path, float $tengah): void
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
        $this->gambar($m, $berkas, $tengah - $lebar / 2, 96, $lebar, $tinggi);
    }
}
