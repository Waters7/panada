<?php

namespace App\Services;

use Mpdf\Mpdf;

/** PDF buku alumni siap cetak: A4 tegak, 3 alumni per halaman, sampul + daftar isi bernomor halaman. */
class BukuAlumniPdf
{
    public function __construct(private BukuAlumniService $buku) {}

    public function buat(int $tahun, string $urut = 'nama', ?int $gel = null): string
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $data = $this->buku->susun($tahun, $urut, untukCetak: true, gel: $gel);

        $mpdf = new Mpdf([
            'format' => 'A4',
            'margin_left' => 16, 'margin_right' => 16, 'margin_top' => 14, 'margin_bottom' => 18, 'margin_footer' => 8,
            'tempDir' => $tmp,
            'default_font' => 'dejavusans',
        ]);
        $mpdf->SetTitle($data['judul']);
        $mpdf->WriteHTML(view('pdf.buku-alumni', $data + [
            'logo' => public_path('img/kemenkes-poltekkes.png'),
            'panada' => public_path('img/panada.svg'),
            'bib' => public_path('img/slogan-bbb.png'),
        ])->render());

        return $mpdf->Output('', 'S');
    }
}
