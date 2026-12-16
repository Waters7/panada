<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GelombangYudisium;
use App\Models\SumpahAcara;
use App\Models\SumpahPeserta;
use App\Services\SumpahNaskahPdf;
use App\Services\SumpahService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SumpahController extends Controller
{
    public function dokumen(Request $request, SumpahAcara $acara, string $jenis, SumpahService $s): Response
    {
        $nama = str($acara->nama)->slug();

        return match ($jenis) {
            'daftar-hadir' => response($s->daftarHadir($acara), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"daftar-hadir-{$nama}.pdf\""]),
            'kartu' => response($s->kartuQr($acara), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"kartu-peserta-{$nama}.pdf\""]),
            'berita_acara', 'sertifikat' => response($s->dokumen($acara, $jenis, $request->query('agama')), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'Content-Disposition' => "attachment; filename=\"{$jenis}-{$nama}".($request->query('agama') ? '-'.str($request->query('agama'))->slug() : '').'.docx"',
            ]),
            default => abort(404),
        };
    }

    /** Naskah sumpah/janji resmi siap cetak: semua peserta, atau disaring prodi/agama/peserta. */
    public function naskah(Request $request, SumpahAcara $acara, SumpahNaskahPdf $pdf): Response
    {
        $agama = $request->query('agama') ? SumpahNaskahPdf::agama($request->query('agama')) : null;
        $isi = $pdf->buat($acara, $request->integer('prodi') ?: null, $agama, $request->integer('peserta') ?: null);
        $nama = 'naskah-sumpah-'.str($acara->nama)->slug().($agama ? '-'.str($agama)->slug() : '');

        return response($isi, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"{$nama}.pdf\""]);
    }

    /** Naskah per gelombang (menu Sumpah Profesi → Alumni): semua, atau disaring prodi/agama/lulusan. */
    public function naskahGelombang(Request $request, GelombangYudisium $gelombang, SumpahNaskahPdf $pdf): Response
    {
        $agama = $request->query('agama') ? SumpahNaskahPdf::agama($request->query('agama')) : null;
        $draf = $request->boolean('draf');
        $isi = $pdf->buatGelombang($gelombang, $request->integer('prodi') ?: null, $agama, $request->integer('lulusan') ?: null, $draf);
        $nama = ($draf ? 'draf-' : '').'naskah-sumpah-'.str($gelombang->nama)->slug().($agama ? '-'.str($agama)->slug() : '');

        return response($isi, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"{$nama}.pdf\""]);
    }

    /** Tujuan QR kartu peserta: petugas memindai di lokasi → hadir dicatat. */
    public function hadir(SumpahPeserta $peserta): View
    {
        $peserta->loadMissing('lulusan.prodi', 'acara');
        $sudah = (bool) $peserta->hadir_at;
        if (! $sudah) {
            $peserta->update(['hadir_at' => now()]);
        }

        return view('admin.sumpah-hadir', ['p' => $peserta, 'sudah' => $sudah]);
    }
}
