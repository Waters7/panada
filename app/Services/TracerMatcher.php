<?php

namespace App\Services;

use App\Models\Lulusan;
use App\Support\Normalisasi;
use Illuminate\Support\Str;

/**
 * Mencocokkan satu baris tracer ke lulusan:
 * 1) NIM persis  2) NIM dibersihkan (".0", spasi)  3) nama + prodi + tahun lulus → perlu konfirmasi manual.
 */
class TracerMatcher
{
    /** @return array{lulusan: ?Lulusan, cara: ?string, perlu_konfirmasi: bool} */
    public function cocokkan(array $baris): array
    {
        $nimMentah = (string) ($baris['NIM'] ?? '');

        if ($nimMentah !== '' && ($l = Lulusan::where('nim', $nimMentah)->first())) {
            return ['lulusan' => $l, 'cara' => 'nim', 'perlu_konfirmasi' => false];
        }

        $nim = Normalisasi::nim($nimMentah);
        if ($nim !== '' && $nim !== $nimMentah && ($l = Lulusan::where('nim', $nim)->first())) {
            return ['lulusan' => $l, 'cara' => 'nim_bersih', 'perlu_konfirmasi' => false];
        }

        $nama = self::kunciNama($baris['Nama Lengkap'] ?? '');
        $prodi = $baris['Asal Program Studi'] ?? null;
        $tahun = substr((string) ($baris['Tanggal Lulus'] ?? ''), 0, 4);
        if ($nama === '' || ! $prodi) {
            return ['lulusan' => null, 'cara' => null, 'perlu_konfirmasi' => false];
        }

        $kandidat = Lulusan::query()
            ->whereHas('prodi', fn ($q) => $q->where('label_tracer_kuesioner', $prodi))
            ->when($tahun, fn ($q) => $q->whereHas('gelombang', fn ($g) => $g->whereYear('tanggal_lulus', $tahun)))
            ->get()
            ->first(fn (Lulusan $l) => self::kunciNama($l->nama) === $nama);

        return ['lulusan' => $kandidat, 'cara' => $kandidat ? 'nama' : null, 'perlu_konfirmasi' => (bool) $kandidat];
    }

    public static function kunciNama(string $nama): string
    {
        return Str::of($nama)->ascii()->lower()->replaceMatches('/[^a-z ]/', '')->squish()->value();
    }
}
