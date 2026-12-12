<?php

namespace App\Services;

use App\Models\Lulusan;
use App\Support\TataLetakIjazah;
use Illuminate\Support\Collection;
use Mpdf\Mpdf;

/**
 * Cetak draft ijazah massal oleh petugas (super admin / admin direktorat): A4 lanskap, satu halaman per lulusan,
 * gambar draft yang sama dengan tampilan lulusan (watermark dirender di server, menyatu dengan piksel).
 * Tidak mengurangi kuota tampil draft milik lulusan.
 */
class CetakDraftPdf
{
    public const MAKS = 200;

    public function __construct(private DraftRenderer $draft) {}

    /**
     * @param  Collection<int, Lulusan>  $daftar
     * @return array{pdf: string, dilewati: array<string, string>}
     */
    public function buat(Collection $daftar): array
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $m = new Mpdf(['format' => 'A4-L', 'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0,
            'margin_header' => 0, 'margin_footer' => 0, 'tempDir' => $tmp, 'default_font' => 'dejavusans', 'autoPageBreak' => false]);
        $m->SetTitle('Draft Ijazah (bukan ijazah sah)');

        $waktu = now();
        $dilewati = [];
        $halaman = 0;
        foreach ($daftar as $l) {
            try {
                $png = $this->draft->png($l, $waktu);
            } catch (\Throwable $e) {
                $dilewati[$l->nim] = 'data draft belum lengkap';

                continue;
            }
            // PNG → JPEG agar berkas massal tetap ringan.
            $im = imagecreatefromstring($png);
            ob_start();
            imagejpeg($im, null, 82);
            $jpg = (string) ob_get_clean();
            imagedestroy($im);

            $m->AddPage();
            $m->imageVars['d'.$l->id] = $jpg;
            $m->Image('var:d'.$l->id, 0, 0, TataLetakIjazah::LEBAR, TataLetakIjazah::TINGGI, 'jpg', '', true, false);
            unset($m->imageVars['d'.$l->id]);
            $halaman++;
        }
        abort_if($halaman === 0, 422, 'Tidak ada draft yang bisa dicetak dari pilihan ini.');

        return ['pdf' => $m->Output('', 'S'), 'dilewati' => $dilewati];
    }
}
