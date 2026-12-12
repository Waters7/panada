<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PerbaikanIjazah;
use App\Services\LembarPerbaikan;
use Illuminate\Http\Response;

/** Unduh lembar perbaikan ijazah (.docx dari template asli, atau PDF). */
class PerbaikanController extends Controller
{
    public function lembar(PerbaikanIjazah $perbaikan, string $format, LembarPerbaikan $lembar): Response
    {
        $nama = 'perbaikan-ijazah-'.$perbaikan->lulusan->nim;

        return match ($format) {
            'pdf' => response($lembar->pdf($perbaikan), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "inline; filename=\"{$nama}.pdf\"",
            ]),
            'docx' => response($lembar->docx($perbaikan), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'Content-Disposition' => "attachment; filename=\"{$nama}.docx\"",
            ]),
            default => abort(404),
        };
    }
}
