<?php

namespace App\Http\Controllers\Api;

use App\Enums\TahapIjazah;
use App\Http\Controllers\Controller;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\PerguruanTinggi;
use App\Models\Prodi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * API baca-saja untuk aplikasi lain (docs/API-INTEGRASI.md). Susunan jawaban adalah kontrak: boleh ditambah, jangan diubah/dihapus.
 * NIK, PIN, tanggal lahir, email, dan nomor WhatsApp sengaja tidak pernah dikirim; hanya ada/tidaknya NIK dan PIN.
 */
class IntegrasiController extends Controller
{
    public function prodi(): JsonResponse
    {
        $pt = PerguruanTinggi::first();

        return response()->json([
            'perguruan_tinggi' => ['kode_pt' => $pt?->kode_pt, 'nama' => $pt?->nama],
            'data' => Prodi::with('jurusan', 'organisasiProfesi')->orderBy('urutan')->get()->map(fn (Prodi $p) => [
                ...$this->isiProdi($p),
                'gelar' => $p->gelar,
                'organisasi_profesi' => $p->organisasiProfesi?->singkatan,
                'diperbarui_at' => $p->updated_at?->toIso8601String(),
            ]),
        ]);
    }

    public function gelombang(): JsonResponse
    {
        return response()->json([
            'data' => GelombangYudisium::withCount('lulusan')->orderBy('tanggal_lulus')->orderBy('id')->get()->map(fn (GelombangYudisium $g) => [
                ...$this->isiGelombang($g),
                'jumlah_lulusan' => $g->lulusan_count,
                'diperbarui_at' => $g->updated_at?->toIso8601String(),
            ]),
        ]);
    }

    public function lulusan(Request $request): JsonResponse
    {
        $d = $request->validate([
            'diubah_sejak' => 'nullable|date',
            'kode_prodi' => 'nullable|digits:5',
            'kelas' => 'nullable|in:Reguler,RPL',
            'gelombang' => 'nullable|integer',
            'tahap' => 'nullable|integer|between:0,9',
            'per_halaman' => 'nullable|integer|between:1,200',
            'cursor' => 'nullable|string|max:500',
        ]);
        $sejak = isset($d['diubah_sejak']) ? Carbon::parse($d['diubah_sejak'])->setTimezone(config('app.timezone')) : null;

        $h = Lulusan::with('prodi.jurusan', 'gelombang')
            // Perubahan SK/tanggal gelombang ikut dihitung sebagai perubahan data lulusannya.
            ->when($sejak, fn ($q) => $q->where(fn ($w) => $w->where('lulusan.updated_at', '>=', $sejak)
                ->orWhereHas('gelombang', fn ($g) => $g->where('updated_at', '>=', $sejak))))
            ->when($d['kode_prodi'] ?? null, fn ($q, $v) => $q->whereHas('prodi', fn ($p) => $p->where('kode_prodi', $v)))
            ->when($d['kelas'] ?? null, fn ($q, $v) => $q->whereHas('prodi', fn ($p) => $p->where('kelas', $v)))
            ->when($d['gelombang'] ?? null, fn ($q, $v) => $q->where('gelombang_id', $v))
            ->when(isset($d['tahap']), fn ($q) => $q->where('tahap', (int) $d['tahap']))
            ->orderBy('id')   // urutan tetap: baris yang berubah saat disalin tidak terlewat
            ->cursorPaginate((int) ($d['per_halaman'] ?? 100));

        return response()->json([
            'data' => collect($h->items())->map(fn (Lulusan $l) => $this->isiLulusan($l)),
            'berikutnya' => $h->nextCursor()?->encode(),
            'waktu_server' => now()->toIso8601String(),
        ]);
    }

    public function satu(string $nim): JsonResponse
    {
        $l = Lulusan::with('prodi.jurusan', 'gelombang')->where('nim', $nim)->first();

        return $l ? response()->json(['data' => $this->isiLulusan($l)]) : response()->json(['pesan' => 'NIM tidak ditemukan.'], 404);
    }

    /** @return array<string, mixed> */
    private function isiProdi(Prodi $p): array
    {
        return ['kode_prodi' => $p->kode_prodi, 'kelas' => $p->kelas, 'jenjang' => $p->jenjang, 'nama' => $p->nama_resmi, 'jurusan' => $p->jurusan->nama];
    }

    /** @return array<string, mixed> */
    private function isiGelombang(GelombangYudisium $g): array
    {
        return [
            'id' => $g->id, 'nama' => $g->nama, 'tahun_akademik' => $g->tahun_akademik, 'nomor_sk' => $g->nomor_sk ?: null,
            'tanggal_sk' => $g->tanggal_sk?->toDateString(), 'tanggal_lulus' => $g->tanggal_sementara ? null : $g->tanggal_lulus?->toDateString(),
            'tanggal_ijazah' => $g->tanggal_ijazah?->toDateString(), 'tanggal_wisuda' => $g->tanggal_wisuda?->toDateString(),
        ];
    }

    /** @return array<string, mixed> */
    private function isiLulusan(Lulusan $l): array
    {
        return [
            'nim' => $l->nim,
            'nama' => $l->nama,
            'jk' => $l->jk,
            'prodi' => $this->isiProdi($l->prodi),
            'gelombang' => $this->isiGelombang($l->gelombang),
            'ipk' => $l->ipk === null ? null : (float) $l->ipk,
            'predikat' => $l->predikat,
            'judul_tugas_akhir' => $l->judul_tugas_akhir,
            'tahap' => ['kode' => $l->tahap->value, 'nama' => $l->tahap->label()],
            'ijazah_diterima' => $l->tahap === TahapIjazah::Diterima,
            'ada_nik' => $l->nik_hash !== null,
            'ada_pin' => $l->pin_hash !== null,
            'diperbarui_at' => $l->updated_at?->toIso8601String(),
        ];
    }
}
