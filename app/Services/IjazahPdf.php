<?php

namespace App\Services;

use App\Models\Lulusan;
use App\Models\ProfilPrinter;
use App\Support\TataLetakIjazah;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * PDF cetak ijazah di atas blanko (A4 lanskap). Mode blanko: HANYA isian dan garis kotak pas foto, tinta hitam;
 * posisi mm dari TataLetakIjazah + offset X/Y & skala profil printer (docs/FORMAT-CETAK.md).
 */
class IjazahPdf
{
    public function __construct(private IjazahMerge $merge) {}

    /** @param  iterable<Lulusan>  $daftar */
    public function buat(iterable $daftar, ?ProfilPrinter $printer = null): string
    {
        $mpdf = $this->mpdf();
        $pertama = true;
        foreach ($daftar as $l) {
            if (! $pertama) {
                $mpdf->AddPage();
            }
            $pertama = false;
            $mpdf->WriteHTML($this->halaman(TataLetakIjazah::unsur($this->merge->data($l)), $printer));
        }

        return $mpdf->Output('', 'S');
    }

    /** Halaman uji: garis bantu + kotak posisi, dicetak di kertas biasa lalu ditumpuk ke blanko. */
    public function halamanUji(?ProfilPrinter $printer = null): string
    {
        $contoh = [
            'PIN' => '405025143012026100007', 'KODE_PT' => '405025', 'KODE_PRODI' => '14301',
            'NAMA' => 'Nama Lulusan Contoh Panjang', 'NIM' => '711430122099', 'TEMPAT_LAHIR' => 'Kawangkoan',
            'TGL_LAHIR' => '13 Januari 2004', 'TGL_LULUS' => '15 September 2026',
            'PRODI_RESMI' => 'Program Studi Keperawatan Program Sarjana Terapan', 'GELAR' => 'Sarjana Terapan Keperawatan (S.Tr.Kep)',
            'KOTA' => 'Manado', 'TGL_IJAZAH' => '2 Oktober 2026', 'JABATAN_KANAN' => 'Ketua Jurusan Keperawatan',
            'NAMA_DIREKTUR' => 'Nama Direktur', 'NIP_DIREKTUR' => '19700101 199001 1 001',
            'NAMA_KANAN' => 'Nama Ketua Jurusan', 'NIP_KANAN' => '19700101 199001 1 001',
        ];
        $mpdf = $this->mpdf();
        $mpdf->WriteHTML($this->halaman(TataLetakIjazah::unsur($contoh), $printer, uji: true));

        return $mpdf->Output('', 'S');
    }

    private function mpdf(): Mpdf
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $dir = rtrim((string) config('panada.huruf.dir'), '/\\');
        $cfg = (new ConfigVariables)->getDefaults();
        $fontCfg = (new FontVariables)->getDefaults();
        $fontData = $fontCfg['fontdata'];
        $fontDir = $cfg['fontDir'];

        // Segoe UI bila tersedia (Pedoman 2025); jika tidak, DejaVu Sans bawaan mPDF.
        $font = 'dejavusans';
        if (is_file($dir.'/segoeui.ttf') && is_file($dir.'/seguisb.ttf') && is_file($dir.'/segoeuib.ttf')) {
            $fontDir[] = $dir;
            $fontData['segoeui'] = ['R' => 'segoeui.ttf', 'B' => 'segoeuib.ttf'];
            $fontData['segoeuisb'] = ['R' => 'seguisb.ttf'];
            $font = 'segoeui';
        }

        $m = new Mpdf([
            // mPDF menukar lebar & tinggi bila orientasi L, jadi ukuran ditulis tegak: hasilnya 297 × 210 mm.
            'format' => [TataLetakIjazah::TINGGI, TataLetakIjazah::LEBAR], 'orientation' => 'L',
            'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0,
            'tempDir' => $tmp, 'fontDir' => $fontDir, 'fontdata' => $fontData, 'default_font' => $font,
        ]);
        // Cetak ukuran sebenarnya: penampil PDF tidak memperkecil halaman ("Fit to page") sehingga isian tetap pas di blanko.
        $m->SetDisplayPreferences('NoPrintScaling');

        return $m;
    }

    /** @param  list<array{teks: string, x: float, y: float, pt: float, gaya: string, rata: string}>  $unsur */
    private function halaman(array $unsur, ?ProfilPrinter $printer, bool $uji = false): string
    {
        $dx = (float) ($printer?->offset_x_mm ?? 0);
        $dy = (float) ($printer?->offset_y_mm ?? 0);
        $sk = (float) ($printer?->skala ?? 1);
        $segoe = str_contains(json_encode(config('panada.huruf')), 'segoe') && is_file(rtrim((string) config('panada.huruf.dir'), '/\\').'/seguisb.ttf');

        $html = '<html><body style="margin:0">';
        if ($uji) {
            for ($x = 10; $x <= 287; $x += 10) {
                $html .= sprintf('<div style="position:absolute;left:%.2fmm;top:0;width:0.15mm;height:210mm;background:#bbb"></div>', $x * $sk + $dx);
            }
            for ($y = 10; $y <= 200; $y += 10) {
                $html .= sprintf('<div style="position:absolute;left:0;top:%.2fmm;width:297mm;height:0.15mm;background:#bbb;overflow:hidden"></div>', $y * $sk + $dy);
            }
        }

        // Garis kotak pas foto 30 × 40 mm, tebal 0,25 mm, garis tepat di tengah batas kotak (docs/FORMAT-CETAK.md).
        $f = TataLetakIjazah::FOTO;
        $garis = 0.25;
        $html .= sprintf('<div style="position:absolute;left:%.3fmm;top:%.3fmm;width:%.3fmm;height:%.3fmm;border:%.2fmm solid #000"></div>',
            $f['x1'] * $sk + $dx - $garis / 2, $f['y1'] * $sk + $dy - $garis / 2,
            ($f['x2'] - $f['x1']) * $sk - $garis, ($f['y2'] - $f['y1']) * $sk - $garis, $garis);

        foreach ($unsur as $u) {
            $pt = $u['pt'] * $sk;
            $tinggi = $pt * 0.3528;
            // Kotak selebar 200 mm yang dipusatkan / dirata-kanan pada x; top = garis dasar − 0,915 tinggi huruf (Segoe UI, terukur ≤ 0,1 mm).
            $lebar = 200 * $sk;
            $x = $u['x'] * $sk + $dx;
            $kiri = $u['rata'] === 'kanan' ? $x - $lebar : $x - $lebar / 2;
            $atas = $u['y'] * $sk + $dy - $tinggi * 0.915;
            $gaya = match ($u['gaya']) {
                'semibold' => $segoe ? 'font-family:segoeuisb;' : 'font-weight:bold;',
                'bold' => 'font-weight:bold;',
                'judul' => 'font-family:dejavuserif;font-weight:bold;',
                default => '',
            };
            $html .= sprintf(
                '<div style="position:absolute;left:%.2fmm;top:%.2fmm;width:%.2fmm;text-align:%s;font-size:%.2fpt;line-height:1;white-space:nowrap;color:#000;%s">%s</div>',
                $kiri, $atas, $lebar, $u['rata'] === 'kanan' ? 'right' : 'center', $pt, $gaya, e($u['teks'])
            );
        }

        return $html.'</body></html>';
    }
}
