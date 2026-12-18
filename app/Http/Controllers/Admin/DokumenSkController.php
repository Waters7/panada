<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DokumenSk;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Membuka PDF dokumen SK dari arsip privat (hak master.lihat). */
class DokumenSkController extends Controller
{
    public function __invoke(DokumenSk $dokumenSk): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($dokumenSk->path), 404, 'Berkas SK tidak ditemukan.');
        $nama = preg_replace('/[^A-Za-z0-9 ._-]/', '_', $dokumenSk->nama_berkas) ?: 'sk.pdf';

        return Storage::disk('local')->response($dokumenSk->path, $nama, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
