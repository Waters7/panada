<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lulusan;
use App\Services\CetakDraftPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CetakDraftController extends Controller
{
    public function __invoke(Request $request, CetakDraftPdf $pdf): Response
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.CetakDraftPdf::MAKS],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Centang minimal satu lulusan.',
            'ids.max' => 'Maksimal '.CetakDraftPdf::MAKS.' draft sekali cetak.',
        ])['ids'];

        $daftar = Lulusan::with('prodi.jurusan', 'gelombang')->whereIn('id', $ids)->get()
            ->sortBy([fn ($a, $b) => $a->prodi->urutan <=> $b->prodi->urutan, fn ($a, $b) => strcmp($a->nama, $b->nama)])->values();
        $hasil = $pdf->buat($daftar);

        activity()->causedBy($request->user())->withProperties([
            'jumlah' => $daftar->count() - count($hasil['dilewati']), 'nim' => $daftar->pluck('nim')->all(), 'dilewati' => $hasil['dilewati'],
        ])->log('Cetak draft ijazah (petugas)');

        return response($hasil['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="draft-ijazah-'.now()->format('Ymd-His').'.pdf"',
        ]);
    }
}
