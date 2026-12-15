<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CetakBatch;
use App\Models\Lulusan;
use App\Models\ProfilPrinter;
use App\Services\CetakIjazahService;
use App\Services\IjazahPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CetakIjazahController extends Controller
{
    /** PDF satu batch bisa dibuka lagi oleh pencetaknya selama ini (mis. tab tertutup), tanpa dihitung cetak ulang. */
    private const JAM_BUKA = 12;

    public function cetak(Request $r, CetakIjazahService $service): RedirectResponse
    {
        $data = $r->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.CetakIjazahService::MAKS],
            'ids.*' => ['integer'],
            'ulang' => ['nullable', 'boolean'],
            'alasan_ulang' => ['required_if_accepted:ulang', 'nullable', 'string', 'max:200'],
            'printer_id' => ['nullable', 'integer', 'exists:profil_printer,id'],
        ], [
            'ids.required' => 'Centang minimal satu lulusan.',
            'ids.max' => 'Maksimal '.CetakIjazahService::MAKS.' ijazah sekali cetak.',
            'alasan_ulang.required_if_accepted' => 'Cetak ulang wajib menyebut alasan.',
        ]);

        $batch = $service->catat($data['ids'], $r->user('web'), $r->boolean('ulang'), $data['alasan_ulang'] ?? null, $data['printer_id'] ?? null);

        return $batch
            ? redirect()->route('admin.cetak-ijazah.pdf', $batch)
            : redirect()->route('admin.cetak-ijazah')->with('galat', 'Tidak ada ijazah yang bisa dicetak dari pilihan itu. Mungkin sudah dicetak petugas lain; periksa daftar terbaru.');
    }

    public function pdf(Request $r, CetakBatch $batch, IjazahPdf $pdf): Response
    {
        $u = $r->user('web');
        abort_unless($batch->user_id === $u->id, 403, 'Berkas ini hanya bisa dibuka petugas yang mencetaknya.');
        abort_if($batch->created_at->lt(now()->subHours(self::JAM_BUKA)), 410, 'Berkas cetak sudah kedaluwarsa. Gunakan cetak ulang di menu Cetak Ijazah.');

        $daftar = CetakIjazahService::urutkan(
            $u->batasiLulusan(Lulusan::query())->whereHas('cetak', fn ($q) => $q->where('cetak_batch_id', $batch->id))->with('prodi.jurusan', 'gelombang')->get()
        );
        abort_if($daftar->isEmpty(), 404);

        activity()->causedBy($u)->withProperties(['batch' => $batch->id, 'jumlah' => $daftar->count()])->log('Membuka PDF cetak ijazah');

        return response($pdf->buat($daftar, ProfilPrinter::find($batch->profil_printer_id)), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="ijazah-batch-'.$batch->id.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
