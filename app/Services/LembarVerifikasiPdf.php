<?php

namespace App\Services;

use App\Models\Lulusan;
use App\Models\VerifikasiLulusan;
use Mpdf\Mpdf;

/** Lembar Verifikasi Draft Ijazah (A4 tegak, mPDF) ber-QR, docs/FORMAT-CETAK.md bagian 4. */
class LembarVerifikasiPdf
{
    public function __construct(private DraftRenderer $draft, private IjazahMerge $merge) {}

    public function buat(Lulusan $l, VerifikasiLulusan $v): string
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }

        $mpdf = new Mpdf([
            'format' => 'A4',
            'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 14, 'margin_bottom' => 14,
            'tempDir' => $tmp,
            'default_font' => 'dejavusans',
        ]);
        $mpdf->SetTitle('Lembar Verifikasi Draft Ijazah '.$l->nim);
        $mpdf->SetWatermarkText(DraftRenderer::teksWatermark($l, $v->created_at), 0.08);
        $mpdf->showWatermarkText = true;

        $html = view('pdf.lembar-verifikasi', [
            'l' => $l->loadMissing('prodi.jurusan', 'gelombang'),
            'v' => $v,
            'd' => $this->merge->data($l),
            'draftPng' => base64_encode($this->draft->png($l, $v->created_at)),
            'url' => route('admin.kode', $v->kode_verifikasi),
            'ttd' => fn (string $path) => storage_path('app/private/'.$path),
        ])->render();

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
