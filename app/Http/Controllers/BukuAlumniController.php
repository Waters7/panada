<?php

namespace App\Http\Controllers;

use App\Models\BukuAlumni;
use App\Models\Lulusan;
use App\Models\Pengaturan;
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
            'direktur' => BukuAlumniService::direktur(),
            'namaDirektur' => Pengaturan::ambil('buku_direktur_nama'),
            'jabatanDirektur' => Pengaturan::ambil('buku_direktur_jabatan'),
        ]);
    }

    public function baca(Request $request, int $tahun, ?int $gel = null): View|RedirectResponse
    {
        abort_unless($this->buku->bolehDibaca($tahun), 404);
        $urut = array_key_exists($request->query('urut'), BukuAlumniService::URUTAN) ? $request->query('urut') : 'nama';
        $jumlahGel = $this->buku->wisudaTahun($tahun)->count();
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
        abort_if($gel !== null && ($gel < 1 || $gel > $this->buku->wisudaTahun($tahun)->count()), 404);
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

    /** Foto, nama, dan jabatan direktur untuk halaman sambutan (berlaku di semua buku): akademik saja. */
    public function simpanDirektur(Request $request): RedirectResponse
    {
        abort_unless($this->pengelola(), 403);
        $data = $request->validate([
            'nama' => ['nullable', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png', 'max:4096'],
            'hapus_foto' => ['boolean'],
        ], [], ['foto' => 'foto direktur']);
        $oleh = auth('web')->id();
        Pengaturan::simpan('buku_direktur_nama', $data['nama'] ?? null, $oleh);
        Pengaturan::simpan('buku_direktur_jabatan', $data['jabatan'] ?? null, $oleh);
        if ($request->boolean('hapus_foto')) {
            Storage::disk('local')->delete(BukuAlumniService::FOTO_DIREKTUR);
        } elseif ($request->file('foto')) {
            // Disimpan ulang sebagai JPEG agar mPDF dan peramban sama-sama bisa memakainya.
            $gambar = imagecreatefromstring((string) file_get_contents($request->file('foto')->getRealPath()));
            abort_if($gambar === false, 422, 'Foto tidak bisa dibaca.');
            ob_start();
            imagejpeg($gambar, null, 90);
            Storage::disk('local')->put(BukuAlumniService::FOTO_DIREKTUR, (string) ob_get_clean());
        }
        activity()->causedBy($oleh)->withProperties(['nama' => $data['nama'] ?? null, 'foto' => $request->hasFile('foto'), 'hapus_foto' => $request->boolean('hapus_foto')])
            ->log('Mengubah halaman sambutan direktur buku alumni');

        return back()->with('pesan', 'Halaman sambutan direktur disimpan.');
    }

    public function fotoDirektur(): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists(BukuAlumniService::FOTO_DIREKTUR), 404);

        return Storage::disk('local')->response(BukuAlumniService::FOTO_DIREKTUR, 'foto-direktur.jpg', ['Cache-Control' => 'private, max-age=86400']);
    }

    /** Lulusan memilih menampilkan/menyembunyikan tanggal lahir dan email di buku (hanya kolom yang dikirim). */
    public function privasi(Request $request): RedirectResponse
    {
        /** @var Lulusan $l */
        $l = auth('lulusan')->user();
        $ubah = [];
        foreach (['tampilkan_tgl_lahir', 'tampilkan_email'] as $k) {
            if ($request->has($k)) {
                $ubah[$k] = $request->boolean($k);
            }
        }
        $l->update($ubah);

        $teks = fn (bool $tampil, string $apa) => $apa.($tampil ? ' ditampilkan' : ' disembunyikan');

        return back()->with('pesan', 'Buku alumni: '.$teks($l->tampilkan_tgl_lahir, 'tanggal lahir').', '.$teks($l->tampilkan_email, 'email').'.');
    }

    private function pengelola(): bool
    {
        return (bool) auth('web')->user()?->can('buku.kelola');
    }
}
