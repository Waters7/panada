<?php

namespace Database\Seeders;

use App\Models\Jurusan;
use App\Models\User;
use Illuminate\Database\Seeder;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Akun petugas asli Poltekkes Kemenkes Manado.
 *
 * NIP TIDAK ditulis di sini (NIP = kata sandi awal, dan repositori bisa dibaca orang lain).
 * NIP dibaca dari daftar pegawai aktif di storage/app/private/import/pegawai_aktif.xlsx
 * (kolom Nama_Pegawai, NIP_Pegawai; berkas ini di .gitignore). Pencocokan memakai pola nama.
 *
 * Kata sandi awal = NIP, wajib diganti saat pertama masuk. Aman dijalankan ulang:
 * akun yang sudah ada hanya diperbarui nama & perannya, kata sandinya tidak disentuh.
 *
 *   php artisan db:seed --class=PetugasSeeder
 */
class PetugasSeeder extends Seeder
{
    public const BERKAS = 'app/private/import/pegawai_aktif.xlsx';

    /** pola nama (regex, tanpa gelar) => [peran, jurusan untuk admin_jurusan] */
    public const DAFTAR = [
        '/Octavianus .*Modami/i' => [['super_admin'], null],
        '/^Arni Elsny Takaendengan/i' => [['admin_direktorat'], null],
        '/^Katlen Fredika Kirojan/i' => [['admin_direktorat', 'admin_jurusan'], 'Gizi'],
        '/^Nina Nurhasanah/i' => [['admin_direktorat'], null],
        '/^Suryati Ismail/i' => [['admin_tracer'], null],
        '/^Kusmiyati\b/i' => [['admin_jurusan'], 'Keperawatan'],
        '/^Fonny Veronika Runtulalo/i' => [['admin_jurusan'], 'Keperawatan'],
        '/^Viviane Marliani Tangkuman/i' => [['admin_jurusan'], 'Kebidanan'],
        '/^Donny Makalalag/i' => [['admin_jurusan'], 'Kesehatan Lingkungan'],
        '/^Sri Handayani Gurning/i' => [['admin_jurusan'], 'Farmasi'],
        '/^Nurmila Sunati/i' => [['admin_jurusan'], 'Teknologi Laboratorium Medis'],
        // Kesehatan Gigi: belum ada admin.
    ];

    /** Bisa diganti di tes (nama fiktif). */
    public array $daftar = self::DAFTAR;

    public function run(?string $berkas = null): void
    {
        $berkas ??= storage_path(self::BERKAS);
        if (! is_file($berkas)) {
            $this->command?->warn('Daftar pegawai tidak ada di '.self::BERKAS.'; akun petugas asli dilewati.');

            return;
        }

        $pegawai = $this->bacaPegawai($berkas);
        $jurusan = Jurusan::pluck('id', 'nama');

        foreach ($this->daftar as $pola => [$peran, $namaJurusan]) {
            $cocok = array_values(array_filter($pegawai, fn ($p) => preg_match($pola, $p['cari'])));
            if (count($cocok) !== 1) {
                $this->command?->error("Pola {$pola}: ".count($cocok).' pegawai cocok (harus tepat 1), dilewati.');

                continue;
            }
            [$p] = $cocok;
            $jurusanId = $namaJurusan ? ($jurusan[$namaJurusan] ?? null) : null;
            if ($namaJurusan && ! $jurusanId) {
                $this->command?->error("Jurusan {$namaJurusan} tidak ada; jalankan MasterSeeder dulu.");

                continue;
            }

            $u = User::firstOrNew(['nip' => $p['nip']]);
            $u->name = $p['nama'];
            $u->jurusan_id = $jurusanId;
            if (! $u->exists) {
                $u->password = $p['nip'];
                $u->wajib_ganti_sandi = true;
                $u->email_verified_at = now();
            }
            $u->save();
            $u->syncRoles($peran);
            $this->command?->line("  {$p['nama']} → ".implode(', ', $peran).($namaJurusan ? " ({$namaJurusan})" : ''));
        }
    }

    /** @return list<array{nama: string, nip: string, cari: string}> */
    private function bacaPegawai(string $berkas): array
    {
        $baris = IOFactory::load($berkas)->getSheet(0)->toArray(null, false, false, false);
        $kepala = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($baris));
        $iNama = array_search('nama_pegawai', $kepala, true);
        $iNip = array_search('nip_pegawai', $kepala, true);
        throw_if($iNama === false || $iNip === false, \RuntimeException::class, 'Kolom Nama_Pegawai / NIP_Pegawai tidak ditemukan.');

        $hasil = [];
        foreach ($baris as $b) {
            $nip = preg_replace('/\D/', '', (string) ($b[$iNip] ?? ''));
            $nama = trim((string) ($b[$iNama] ?? ''));
            if ($nama === '' || strlen($nip) !== 18) {
                continue;
            }
            // Buang gelar depan (Dr., Dra., Ns.) agar pola ^Nama cocok.
            $tanpaGelar = preg_replace('/^((Dr|Dra|Drs|Ir|Ns|Prof|H|Hj)\.\s*)+/i', '', $nama);
            $hasil[] = ['nama' => $nama, 'nip' => $nip, 'cari' => $tanpaGelar];
        }

        return $hasil;
    }
}
