<?php

namespace App\Services;

use App\Models\PerbaikanIjazah;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Lembar perbaikan ijazah (docs/FORMAT-CETAK.md bagian 2).
 * DOCX: dari templates/format_perbaikan_ijazah.docx lewat PhpWord TemplateProcessor (format identik).
 * PDF : konversi DOCX dengan LibreOffice headless bila PANADA_SOFFICE diisi; bila tidak, mPDF
 *       yang meniru tata letak template (A4 lanskap, margin 12,7 mm, tabel 2 × 100 mm).
 */
class LembarPerbaikan
{
    /** Teks contoh di template yang diganti placeholder. */
    private const PIN_CONTOH = '405025484012025100057';

    private const TERTULIS_CONTOH = '38669';

    private const SEHARUSNYA_CONTOH = '13 November 2005';

    public function docx(PerbaikanIjazah $p): string
    {
        $tp = new TemplateProcessor($this->templateSiap());
        $esc = fn (string $v) => Settings::isOutputEscapingEnabled() ? $v : htmlspecialchars($v, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $tp->setValue('pin', $esc((string) $p->pin_baru));
        $tp->cloneRowAndSetValues('tertulis', array_map(fn ($b) => [
            'tertulis' => $esc((string) $b['tertulis']),
            'seharusnya' => $esc((string) $b['seharusnya']),
        ], $p->baris));

        $keluar = $this->tmp('docx');
        $tp->saveAs($keluar);
        $isi = file_get_contents($keluar);
        @unlink($keluar);

        return $isi;
    }

    public function pdf(PerbaikanIjazah $p): string
    {
        $soffice = (string) config('panada.perbaikan.soffice');

        return $soffice !== '' && is_file($soffice) ? $this->pdfLibreOffice($p, $soffice) : $this->pdfMpdf($p);
    }

    public static function caraPdf(): string
    {
        $s = (string) config('panada.perbaikan.soffice');

        return $s !== '' && is_file($s) ? 'libreoffice' : 'mpdf';
    }

    private function pdfLibreOffice(PerbaikanIjazah $p, string $soffice): string
    {
        $dir = storage_path('app/perbaikan/tmp-'.bin2hex(random_bytes(6)));
        mkdir($dir, 0775, true);
        file_put_contents($docx = $dir.'/lembar.docx', $this->docx($p));

        $proses = new Process([$soffice, '--headless', '--convert-to', 'pdf', '--outdir', $dir, $docx]);
        $proses->setTimeout(90)->run();
        $pdf = $dir.'/lembar.pdf';
        if (! $proses->isSuccessful() || ! is_file($pdf)) {
            throw new RuntimeException('Konversi LibreOffice gagal: '.$proses->getErrorOutput());
        }
        $isi = file_get_contents($pdf);
        array_map('unlink', glob($dir.'/*'));
        rmdir($dir);

        return $isi;
    }

    private function pdfMpdf(PerbaikanIjazah $p): string
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $dir = rtrim((string) config('panada.huruf.dir'), '/\\');
        $cfg = (new ConfigVariables)->getDefaults();
        $fontData = (new FontVariables)->getDefaults()['fontdata'];
        $fontDir = $cfg['fontDir'];
        $font = 'dejavusans';
        // Aptos (huruf template) jarang terpasang di server; pakai Segoe UI bila ada.
        foreach (['aptos' => ['aptos.ttf', 'aptos-bold.ttf'], 'segoeui' => ['segoeui.ttf', 'segoeuib.ttf']] as $nama => [$r, $b]) {
            if (is_file("{$dir}/{$r}") && is_file("{$dir}/{$b}")) {
                $fontDir[] = $dir;
                $fontData[$nama] = ['R' => $r, 'B' => $b];
                $font = $nama;
                break;
            }
        }

        $mpdf = new Mpdf([
            'format' => 'A4-L',
            'margin_left' => 12.7, 'margin_right' => 12.7, 'margin_top' => 12.7, 'margin_bottom' => 12.7,
            'tempDir' => $tmp, 'fontDir' => $fontDir, 'fontdata' => $fontData, 'default_font' => $font,
        ]);
        $mpdf->SetTitle('Lembar Perbaikan Ijazah '.$p->lulusan->nim);
        // Logogram di belakang teks: 138,2 × 125,1 mm, x 85,7 mm, y 41 mm, alpha 5%.
        $mpdf->SetWatermarkImage(public_path('img/logogram.png'), 0.05, [138.2, 125.1], [85.7, 41]);
        $mpdf->showWatermarkImage = true;

        $mpdf->WriteHTML(view('pdf.lembar-perbaikan', ['p' => $p])->render());

        return $mpdf->Output('', 'S');
    }

    /** Salinan template dengan placeholder ${pin}, ${tertulis}, ${seharusnya} (teks contoh terpecah di beberapa run). */
    private function templateSiap(): string
    {
        $asli = base_path('templates/format_perbaikan_ijazah.docx');
        $siap = storage_path('app/perbaikan/template-'.substr(md5_file($asli), 0, 12).'.docx');
        if (is_file($siap)) {
            return $siap;
        }
        if (! is_dir(dirname($siap))) {
            mkdir(dirname($siap), 0775, true);
        }
        copy($asli, $siap);

        $zip = new ZipArchive;
        $zip->open($siap);
        $xml = $zip->getFromName('word/document.xml');

        $pinPola = '/'.implode('(?:<\/w:t><\/w:r>(?:<w:proofErr[^>]*\/>)*<w:r(?: [^>]*)?>(?:<w:rPr>.*?<\/w:rPr>)?<w:t(?: [^>]*)?>)?', str_split(self::PIN_CONTOH, 1)).'/s';
        $xml = preg_replace_callback($pinPola, fn () => '${pin}', $xml, 1, $n1);
        $xml = str_replace('>'.self::TERTULIS_CONTOH.'<', '>${tertulis}<', $xml, $n2);
        $xml = str_replace('>'.self::SEHARUSNYA_CONTOH.'<', '>${seharusnya}<', $xml, $n3);
        if ($n1 !== 1 || $n2 !== 1 || $n3 !== 1) {
            $zip->close();
            @unlink($siap);
            throw new RuntimeException('Template perbaikan berubah: teks contoh PIN/Tertulis/Seharusnya tidak ditemukan.');
        }
        $zip->addFromString('word/document.xml', $xml);
        $zip->close();

        return $siap;
    }

    private function tmp(string $ext): string
    {
        $dir = storage_path('app/perbaikan');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir.'/keluar-'.bin2hex(random_bytes(6)).'.'.$ext;
    }
}
