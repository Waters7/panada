<?php

namespace App\Http\Controllers;

use App\Enums\TahapIjazah;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Support\Normalisasi;
use App\Support\TahunAktif;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        $tahun = TahunAktif::ambil();
        $gelombang = GelombangYudisium::whereYear('tanggal_lulus', $tahun)->where('tanggal_sementara', false)->latest('tanggal_lulus')->first();

        $angka = [
            'lulusan' => Lulusan::whereHas('gelombang', fn ($g) => $g->whereYear('tanggal_lulus', $tahun))->count(),
            'terverifikasi' => Lulusan::whereHas('gelombang', fn ($g) => $g->whereYear('tanggal_lulus', $tahun))
                ->where('tahap', '>=', TahapIjazah::DisetujuiJurusan->value)->count(),
            'dikirim' => Lulusan::whereHas('gelombang', fn ($g) => $g->whereYear('tanggal_lulus', $tahun))
                ->where('tahap', '>=', TahapIjazah::DikirimLulusan->value)->count(),
        ];

        return view('publik.beranda', [
            'gelombang' => $gelombang,
            'tahun' => $tahun,
            'angka' => $angka,
            'semuaGelombang' => GelombangYudisium::where('tanggal_sementara', false)->orderByDesc('tanggal_lulus')->take(3)->get(),
        ]);
    }

    /** Pelacak status publik: hanya tahap, tanpa nama/TTL/PIN (M3). */
    public function cekStatus(Request $request): View
    {
        $nim = Normalisasi::nim((string) $request->query('nim', ''));
        $lulusan = $nim !== '' ? Lulusan::with('gelombang:id,tahap_sumprof')->where('nim', $nim)->first(['id', 'nim', 'tahap', 'gelombang_id']) : null;

        return view('publik.cek-status', [
            'nim' => $nim,
            'dicari' => $request->filled('nim'),
            'tahapSaatIni' => $lulusan?->tahap,
            'tertahan' => $lulusan?->punyaMasalahTerbuka() ?? false,
            'tahapSumprof' => $lulusan?->gelombang?->tahap_sumprof,
        ]);
    }
}
