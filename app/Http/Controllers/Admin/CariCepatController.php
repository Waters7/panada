<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lulusan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cari cepat lulusan (Ctrl+K) berdasarkan NIM atau nama, dibatasi jurusan bagi admin jurusan. */
class CariCepatController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $u = $request->user();
        $kata = trim((string) $request->query('q'));
        if (mb_strlen($kata) < 3 || ! $u->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_jurusan'])) {
            return response()->json([]);
        }

        $hasil = $u->batasiLulusan(Lulusan::query())->with('prodi:id,nama_singkat')->cari($kata)
            ->orderBy('nama')->limit(8)->get(['id', 'nim', 'nama', 'prodi_id', 'tahap'])
            ->map(fn (Lulusan $l) => [
                'judul' => $l->nama,
                'sub' => $l->nim.' · '.($l->prodi?->nama_singkat ?? '-').' · '.$l->tahap->label(),
                'url' => route('admin.lulusan', $l),
            ]);

        return response()->json($hasil);
    }
}
