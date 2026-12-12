<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TahapIjazah;
use App\Http\Controllers\Controller;
use App\Models\CetakBatch;
use App\Models\ImporYudisium;
use App\Models\Lulusan;
use App\Models\ProfilPrinter;
use App\Models\TandaTerimaIjazah;
use App\Models\User;
use App\Models\VerifikasiLulusan;
use App\Services\IjazahMerge;
use App\Services\IjazahPdf;
use App\Services\LembarVerifikasiPdf;
use App\Services\TemplateImporXlsx;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    private function petugas(Request $r): User
    {
        return $r->user();
    }

    /** Admin jurusan hanya boleh membuka lulusan jurusannya. */
    private function bolehLihat(Request $r, Lulusan $l): void
    {
        $u = $this->petugas($r);
        abort_if($u->terbatasJurusan() && $l->prodi->jurusan_id !== $u->jurusan_id, 403, 'Lulusan ini bukan dari jurusan Anda.');
    }

    /** /v/{kode}: hasil pindai QR lembar verifikasi (PND-…) atau tanda terima (TT-…). */
    public function kode(Request $r, string $kode): RedirectResponse
    {
        $kode = strtoupper(trim($kode));
        $v = str_starts_with($kode, 'TT-')
            ? TandaTerimaIjazah::where('kode_qr', $kode)->firstOrFail()
            : VerifikasiLulusan::where('kode_verifikasi', $kode)->firstOrFail();
        $this->bolehLihat($r, $v->lulusan);

        return redirect()->route('admin.lulusan', $v->lulusan_id);
    }

    /** Template Excel calon yudisium / wisuda (kode prodi sesuai jurusan pengunduh). */
    public function templateImpor(Request $r, TemplateImporXlsx $template): Response
    {
        return response($template->buat($r->user()), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template-calon-yudisium-wisuda.xlsx"',
        ]);
    }

    /** Berkas privat lulusan: foto, tanda tangan, bukti koreksi. */
    public function lulusan(Request $r, Lulusan $lulusan, string $jenis, ?string $kunci = null): StreamedResponse
    {
        $this->bolehLihat($r, $lulusan);
        $v = $lulusan->verifikasiTerakhir;

        $path = match ($jenis) {
            'foto' => $lulusan->foto_path,
            'ttd' => in_array($kunci, ['nama', 'nim', 'ttl'], true) ? $v?->{"ttd_{$kunci}_path"} : null,
            'bukti' => $v?->koreksi[$kunci]['bukti'] ?? null,
            default => null,
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, max-age=60']);
    }

    public function lembar(Request $r, Lulusan $lulusan, LembarVerifikasiPdf $pdf): Response
    {
        $this->bolehLihat($r, $lulusan);
        $v = $lulusan->verifikasiTerakhir;
        abort_unless($v, 404);

        return response($pdf->buat($lulusan, $v), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="lembar-verifikasi-'.$lulusan->nim.'.pdf"',
        ]);
    }

    /** Unduh baris bermasalah dari laporan impor (Excel) untuk diperbaiki lalu diunggah ulang. */
    public function barisBermasalah(Request $r, ImporYudisium $impor): StreamedResponse
    {
        $baris = $impor->baris_bermasalah ?? [];
        $kolom = collect($baris)->flatMap(fn ($b) => array_keys($b['data'] ?? []))->unique()->values()->all();

        $ss = new Spreadsheet;
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Bermasalah');
        $sheet->fromArray(array_merge(['baris_asal', 'status', 'alasan'], $kolom), null, 'A1');
        $i = 2;
        foreach ($baris as $b) {
            $isi = [$b['baris'], $b['status'], implode('; ', $b['alasan'])];
            foreach ($kolom as $k) {
                $isi[] = $b['data'][$k] ?? null;
            }
            $sheet->fromArray($isi, null, 'A'.$i++, true);
        }
        foreach (range('A', 'L') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($ss) {
            (new Xlsx($ss))->save('php://output');
        }, "impor-{$impor->id}-baris-bermasalah.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Cetak satu ijazah (POST): mencatat cetak & memindahkan ke Tercetak, lalu mengirim PDF. */
    public function cetakSatuan(Request $r, Lulusan $lulusan, IjazahPdf $pdf, IjazahMerge $merge): Response|RedirectResponse
    {
        $u = $this->petugas($r);
        $lulusan->loadMissing('prodi', 'gelombang');
        $sudah = $lulusan->cetak()->count();
        $data = $r->validate([
            'alasan_ulang' => [$sudah ? 'required' : 'nullable', 'string', 'max:200'],
            'nomor_blanko' => ['nullable', 'string', 'max:40'],
            'printer_id' => ['nullable', 'exists:profil_printer,id'],
        ], ['alasan_ulang.required' => 'Cetak ulang wajib menyebut alasan (rusak, salah posisi, salah data).']);

        $kurang = $merge->kekurangan($lulusan);
        if (! $lulusan->tahap->minimal(TahapIjazah::DisetujuiJurusan)) {
            $kurang[] = 'Belum disetujui jurusan';
        }
        if ($kurang) {
            return back()->with('galat', 'Belum bisa dicetak: '.implode(', ', $kurang).'.');
        }
        if ($sudah >= 2 && ! $u->hasRole('super_admin')) {
            return back()->with('galat', 'Cetakan ke-'.($sudah + 1).' butuh persetujuan super admin.');
        }

        DB::transaction(function () use ($lulusan, $u, $sudah, $data) {
            $lulusan->cetak()->create([
                'cetakan_ke' => $sudah + 1,
                'nomor_blanko' => $data['nomor_blanko'] ?? null,
                'alasan_ulang' => $data['alasan_ulang'] ?? null,
                'disetujui_oleh' => $sudah >= 2 ? $u->id : null,
                'user_id' => $u->id,
                'dicetak_at' => now(),
            ]);
            $lulusan->catat($sudah ? 'Dicetak ulang' : 'Dicetak', $u->pelaku(), array_filter([
                'cetakan_ke' => $sudah + 1, 'alasan' => $data['alasan_ulang'] ?? null, 'nomor_blanko' => $data['nomor_blanko'] ?? null,
            ]));
            if (! $lulusan->tahap->minimal(TahapIjazah::Tercetak)) {
                $lulusan->pindahTahap(TahapIjazah::Tercetak, $u->pelaku());
            }
        });

        return $this->kirimPdf($pdf->buat([$lulusan], ProfilPrinter::find($data['printer_id'] ?? null)), "ijazah-{$lulusan->nim}.pdf");
    }

    /** Cetak per prodi + gelombang: hanya yang siap cetak; yang lain dilewati (alasan tampil di Status Ijazah). */
    public function cetakProdi(Request $r, IjazahPdf $pdf, IjazahMerge $merge): Response|RedirectResponse
    {
        $u = $this->petugas($r);
        $data = $r->validate([
            'prodi_id' => ['required', 'exists:prodi,id'],
            'gelombang_id' => ['required', 'exists:gelombang_yudisium,id'],
            'printer_id' => ['nullable', 'exists:profil_printer,id'],
        ]);

        $daftar = Lulusan::siapCetak()->with('prodi.jurusan', 'gelombang')
            ->where('prodi_id', $data['prodi_id'])->where('gelombang_id', $data['gelombang_id'])
            ->whereDoesntHave('cetak')->orderBy('nim')->get()
            ->filter(fn (Lulusan $l) => $merge->kekurangan($l) === [])->values();

        if ($daftar->isEmpty()) {
            return back()->with('galat', 'Tidak ada lulusan siap cetak (yang belum pernah dicetak) di prodi dan gelombang ini.');
        }

        DB::transaction(function () use ($daftar, $u, $data) {
            $batch = CetakBatch::create([
                'gelombang_id' => $data['gelombang_id'], 'prodi_id' => $data['prodi_id'],
                'profil_printer_id' => $data['printer_id'] ?? null, 'user_id' => $u->id,
            ]);
            foreach ($daftar as $l) {
                $l->cetak()->create(['cetak_batch_id' => $batch->id, 'cetakan_ke' => 1, 'user_id' => $u->id, 'dicetak_at' => now()]);
                $l->catat('Dicetak', $u->pelaku(), ['batch' => $batch->id]);
                $l->pindahTahap(TahapIjazah::Tercetak, $u->pelaku(), 'Cetak per prodi, batch '.$batch->id);
            }
        });

        return $this->kirimPdf($pdf->buat($daftar, ProfilPrinter::find($data['printer_id'] ?? null)), 'ijazah-prodi-'.$data['prodi_id'].'.pdf');
    }

    public function halamanUji(Request $r, IjazahPdf $pdf): Response
    {
        return $this->kirimPdf($pdf->halamanUji(ProfilPrinter::find($r->query('printer_id'))), 'halaman-uji-ijazah.pdf');
    }

    private function kirimPdf(string $isi, string $nama): Response
    {
        return response($isi, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$nama.'"']);
    }
}
