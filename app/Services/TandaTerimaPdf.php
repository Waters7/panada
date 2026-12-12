<?php

namespace App\Services;

use App\Models\TandaTerimaIjazah;
use Mpdf\Mpdf;

/** PDF tanda terima ijazah (A4 tegak) ber-QR ke halaman lulusan di menu petugas. */
class TandaTerimaPdf
{
    public function buat(TandaTerimaIjazah $tt): string
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }

        $tt->loadMissing('lulusan.prodi.jurusan', 'lulusan.gelombang', 'petugas', 'cetak');
        $mpdf = new Mpdf([
            'format' => 'A4',
            'margin_left' => 18, 'margin_right' => 18, 'margin_top' => 16, 'margin_bottom' => 16,
            'tempDir' => $tmp,
            'default_font' => 'dejavusans',
        ]);
        $mpdf->SetTitle('Tanda Terima Ijazah '.$tt->lulusan->nim);

        $mpdf->WriteHTML(view('pdf.tanda-terima', [
            'tt' => $tt,
            'l' => $tt->lulusan,
            'url' => route('admin.kode', $tt->kode_qr),
            'berkas' => fn (?string $path) => $path ? storage_path('app/private/'.$path) : null,
        ])->render());

        return $mpdf->Output('', 'S');
    }
}
