<?php

namespace App\Services;

use App\Enums\TahapIjazah;
use App\Models\CalonWisudawan;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Alur calon wisudawan: draf → diajukan (admin jurusan) → disetujui / dikembalikan (admin direktorat).
 * Persetujuan membuat data Lulusan pada gelombang yang dipilih; sebelum itu data calon tidak masuk modul mana pun.
 */
class CalonWisudawanService
{
    public function __construct(private YudisiumImporter $importer) {}

    /** Alasan NIM tidak bisa dipakai petugas ini, atau null bila bebas / boleh diperbarui. */
    public function kendalaNim(string $nim, User $u, ?int $kecualiId = null): ?string
    {
        if ($l = Lulusan::with('gelombang')->where('nim', $nim)->first()) {
            return "NIM sudah terdaftar sebagai lulusan ({$l->gelombang->nama})";
        }
        $c = CalonWisudawan::with('prodi')->where('nim', $nim)->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))->first();

        return match (true) {
            ! $c => null,
            $u->terbatasJurusan() && (int) $c->prodi->jurusan_id !== (int) $u->jurusan_id => 'NIM sudah diisi jurusan lain',
            ! $c->bisaDiubah() => 'NIM sudah '.($c->status === 'diajukan' ? 'diajukan, menunggu validasi' : 'disetujui'),
            default => null,
        };
    }

    /**
     * Excel template calon → draf. Baris bermasalah tidak disimpan dan dilaporkan (aturan 10).
     *
     * @return array{galat: ?string, baru: int, diperbarui: int, ditolak: list<array{baris: int, nim: string, nama: string, alasan: string}>}
     */
    public function unggah(string $path, User $u): array
    {
        $baca = $this->importer->bacaCalon($path, $u);
        $hasil = ['galat' => $baca['galat'], 'baru' => 0, 'diperbarui' => 0, 'ditolak' => []];

        foreach ($baca['baris'] as $no => $b) {
            $alasan = $b['tolak'] ?: array_filter([$this->kendalaNim($b['nim'], $u)]);
            if ($alasan) {
                $hasil['ditolak'][] = ['baris' => $no, 'nim' => (string) $b['nim'], 'nama' => (string) ($b['atribut']['nama'] ?? ''), 'alasan' => implode('; ', $alasan)];

                continue;
            }
            $c = CalonWisudawan::firstOrNew(['nim' => $b['nim']]);
            $hasil[$c->exists ? 'diperbarui' : 'baru']++;
            $c->fill([...collect($b['atribut'])->except('pin')->all(), ...$b['kontak'],
                // NIM & umur dihitung ulang oleh CalonWisudawan::periksa(), jadi tidak disimpan ganda.
                'catatan_sistem' => collect($b['tanda'])->pluck(0)->reject(fn ($t) => str_starts_with($t, 'Periksa NIM') || str_starts_with($t, 'Tahun lahir'))->values()->all() ?: null, 'diinput_oleh' => $u->id])->save();
        }
        if ($hasil['baru'] + $hasil['diperbarui'] > 0) {
            activity()->causedBy($u)->withProperties(['baru' => $hasil['baru'], 'diperbarui' => $hasil['diperbarui']])->log('Calon wisudawan diunggah');
        }

        return $hasil;
    }

    /** @return array{ok: int, gagal: list<string>} */
    public function ajukan(array $ids, User $u): array
    {
        return $this->tiap($ids, $u, ['draf', 'dikembalikan'], function (CalonWisudawan $c) {
            if ($kurang = $c->kurang()) {
                return 'lengkapi '.implode(', ', $kurang);
            }
            $c->update(['status' => 'diajukan', 'diajukan_at' => now(), 'catatan_validasi' => null]);

            return null;
        }, 'Calon wisudawan diajukan');
    }

    /** @return array{ok: int, gagal: list<string>} */
    public function kembalikan(array $ids, string $catatan, User $u): array
    {
        return $this->tiap($ids, $u, ['diajukan'], function (CalonWisudawan $c) use ($catatan, $u) {
            $c->update(['status' => 'dikembalikan', 'catatan_validasi' => $catatan, 'divalidasi_oleh' => $u->id, 'divalidasi_at' => now()]);

            return null;
        }, 'Calon wisudawan dikembalikan', ['catatan' => $catatan]);
    }

    /** @return array{ok: int, gagal: list<string>} */
    public function setujui(array $ids, GelombangYudisium $g, User $u): array
    {
        return $this->tiap($ids, $u, ['diajukan'], function (CalonWisudawan $c) use ($g, $u) {
            if ($kurang = $c->kurang()) {
                return 'belum lengkap: '.implode(', ', $kurang);
            }
            if (Lulusan::where('nim', $c->nim)->exists()) {
                return 'NIM sudah terdaftar sebagai lulusan';
            }
            $l = Lulusan::create([
                ...$c->only(['prodi_id', 'nim', 'nama', 'tempat_lahir', 'tanggal_lahir', 'nik', 'jk', 'agama', 'ipk', 'predikat', 'email', 'no_wa', 'judul_tugas_akhir']),
                'gelombang_id' => $g->id,
                'tahap' => TahapIjazah::Diimpor,
                'kuota_draft' => config('panada.draft.kuota', 2),
                'catatan_impor' => $c->periksa() ?: null,
            ]);
            $l->catat('Disetujui dari calon wisudawan', $u->pelaku(), ['gelombang' => $g->nama, 'diinput' => $c->penginput?->name]);
            $c->update(['status' => 'disetujui', 'catatan_validasi' => null, 'divalidasi_oleh' => $u->id, 'divalidasi_at' => now(), 'lulusan_id' => $l->id]);

            return null;
        }, 'Calon wisudawan disetujui', ['gelombang' => $g->nama]);
    }

    /**
     * Proses satu per satu dengan baris terkunci; status diperiksa ulang agar dua petugas tidak memproses calon yang sama.
     *
     * @return array{ok: int, gagal: list<string>}
     */
    private function tiap(array $ids, User $u, array $dari, Closure $aksi, string $log, array $info = []): array
    {
        $ok = $gagal = [];
        foreach (CalonWisudawan::untuk($u)->whereKey($ids)->orderBy('nim')->pluck('id') as $id) {
            DB::transaction(function () use ($id, $dari, $aksi, &$ok, &$gagal) {
                $c = CalonWisudawan::with('prodi')->lockForUpdate()->find($id);
                if (! $c) {
                    return;
                }
                $alasan = in_array($c->status, $dari, true) ? $aksi($c) : 'status sudah '.mb_strtolower(CalonWisudawan::STATUS[$c->status]);
                if ($alasan === null) {
                    $ok[] = $c->nim;
                } else {
                    $gagal[] = "{$c->nama} ({$c->nim}): {$alasan}";
                }
            });
        }
        if ($ok) {
            activity()->causedBy($u)->withProperties(['nim' => $ok] + $info)->log($log);
        }

        return ['ok' => count($ok), 'gagal' => $gagal];
    }
}
