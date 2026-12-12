<?php

namespace App\Http\Controllers;

use App\Models\BukuAlumni;
use App\Models\Lulusan;
use App\Services\BukuAlumniPdf;
use App\Services\BukuAlumniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Buku alumni (SPEC Modul 5): hanya untuk pengguna yang sudah masuk (lulusan atau petugas). */
class BukuAlumniController extends Controller
{
    public function __construct(private BukuAlumniService $buku) {}

    public function rak(): View
    {
        return view('buku.rak', [
            'rak' => $this->buku->rak(),
            'pengelola' => $this->pengelola(),
        ]);
    }

    public function baca(Request $request, int $tahun, ?int $gel = null): View|RedirectResponse
    {
        abort_unless($this->buku->bolehDibaca($tahun), 404);
        $urut = array_key_exists($request->query('urut'), BukuAlumniService::URUTAN) ? $request->query('urut') : 'nama';
        $jumlahGel = $this->buku->gelombangTahun($tahun)->count();
        if ($gel === null && $jumlahGel > 1) {
            return redirect()->route('buku.rak');      // tiap gelombang punya buku sendiri
        }
        abort_if($gel !== null && ($gel < 1 || $gel > $jumlahGel), 404);
        $data = $this->buku->susun($tahun, $urut, gel: $gel);
        abort_if($data['jumlah'] === 0, 404, 'Belum ada lulusan untuk angkatan ini.');

        return view('buku.baca', $data + [
            'urut' => $urut,
            'gel' => $gel,
            'saya' => auth('lulusan')->id(),
            'tanpaFoto' => $this->pengelola() ? $this->buku->tanpaFoto($tahun) : collect(),
        ]);
    }

    public function pdf(Request $request, int $tahun, BukuAlumniPdf $pdf, ?int $gel = null): Response
    {
        abort_unless($this->buku->bolehDibaca($tahun), 404);
        abort_if($gel !== null && ($gel < 1 || $gel > $this->buku->gelombangTahun($tahun)->count()), 404);
        $urut = array_key_exists($request->query('urut'), BukuAlumniService::URUTAN) ? $request->query('urut') : 'nama';
        $nama = 'buku-alumni-'.$tahun.($gel ? "-gelombang-{$gel}" : '');

        return response($pdf->buat($tahun, $urut, $gel), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$nama}.pdf\"",
        ]);
    }

    public function foto(Lulusan $lulusan): StreamedResponse
    {
        abort_unless($lulusan->foto_path && Storage::disk('local')->exists($lulusan->foto_path), 404);
        abort_unless($this->buku->bolehDibaca((int) $lulusan->gelombang->tanggal_lulus->format('Y')), 404);

        return Storage::disk('local')->response($lulusan->foto_path, headers: ['Cache-Control' => 'private, max-age=3600']);
    }

    /** Pengaturan buku per angkatan (judul, sambutan direktur, terbit): akademik saja. */
    public function simpan(Request $request, int $tahun): RedirectResponse
    {
        abort_unless($this->pengelola(), 403);
        $data = $request->validate([
            'judul' => ['nullable', 'string', 'max:120'],
            'sambutan' => ['nullable', 'string', 'max:2500'],
            'terbit' => ['boolean'],
        ], ['sambutan.max' => 'Sambutan maksimal 2.500 karakter agar muat satu halaman.']);
        BukuAlumni::updateOrCreate(['tahun_lulus' => $tahun], [
            'judul' => $data['judul'] ?: "Buku Alumni Lulusan {$tahun}",
            'sambutan' => $data['sambutan'] ?? null,
            'terbit' => $request->boolean('terbit'),
        ]);

        return back()->with('pesan', "Pengaturan buku {$tahun} disimpan.");
    }

    /** Lulusan memilih menampilkan/menyembunyikan tanggal lahir di buku. */
    public function privasi(Request $request): RedirectResponse
    {
        /** @var Lulusan $l */
        $l = auth('lulusan')->user();
        $l->update(['tampilkan_tgl_lahir' => $request->boolean('tampilkan_tgl_lahir')]);

        return back()->with('pesan', $l->tampilkan_tgl_lahir ? 'Tanggal lahir ditampilkan di buku alumni.' : 'Tanggal lahir disembunyikan dari buku alumni.');
    }

    private function pengelola(): bool
    {
        return (bool) auth('web')->user()?->hasAnyRole(['super_admin', 'admin_direktorat']);
    }
}
