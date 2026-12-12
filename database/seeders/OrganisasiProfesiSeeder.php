<?php

namespace Database\Seeders;

use App\Models\OrganisasiProfesi;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

/**
 * Organisasi profesi & profesi per prodi, disalin dari naskah sumpah resmi
 * (15 September dan 7 Desember 2026). Nama wakil OP dan tanda tangannya diisi di aplikasi.
 */
class OrganisasiProfesiSeeder extends Seeder
{
    public const OP = [
        'PPNI' => 'Persatuan Perawat Nasional Indonesia',
        'IBI' => 'Ikatan Bidan Indonesia',
        'PERSAGI' => 'Persatuan Ahli Gizi Indonesia',
        'HAKLI' => 'Himpunan Ahli Kesehatan Lingkungan Indonesia',
        'PAFI' => 'Persatuan Ahli Farmasi Indonesia',
        'PATELKI' => 'Persatuan Ahli Teknologi Laboratorium Medik Indonesia',
        'PTGMI' => 'Persatuan Terapis Gigi dan Mulut Indonesia',
        'PPPKMI' => 'Perkumpulan Promotor dan Pendidik Kesehatan Masyarakat Indonesia',
    ];

    /** nama singkat prodi => [OP, judul naskah, nama profesi di paragraf pembuka] */
    public const PRODI = [
        'Profesi Ners' => ['PPNI', 'PROFESI NERS', 'Ners'],
        'Sarjana Terapan (STr.) Keperawatan' => ['PPNI', 'TENAGA PERAWAT VOKASI', 'Perawat Vokasi'],
        'Diploma Tiga Keperawatan' => ['PPNI', 'TENAGA PERAWAT VOKASI', 'Perawat Vokasi'],
        'Sarjana Terapan (STr.) Promosi Kesehatan' => ['PPPKMI', 'PROFESI PROMOTOR KESEHATAN', 'Promotor Kesehatan'],
        'Diploma Tiga Kebidanan' => ['IBI', 'BIDAN', 'Bidan'],
        'Sarjana Terapan (STr.) Kebidanan RPL' => ['IBI', 'BIDAN', 'Bidan'],
        'Sarjana Terapan (STr.) Sanitasi Lingkungan' => ['HAKLI', 'TENAGA SANITASI LINGKUNGAN', 'Tenaga Sanitasi Lingkungan'],
        'Sarjana Terapan (STr.) Sanitasi Lingkungan RPL' => ['HAKLI', 'TENAGA SANITASI LINGKUNGAN', 'Tenaga Sanitasi Lingkungan'],
        'Diploma Tiga Sanitasi' => ['HAKLI', 'TENAGA SANITASI LINGKUNGAN', 'Tenaga Sanitasi Lingkungan'],
        'Sarjana Terapan (STr.) Gizi dan Dietetika' => ['PERSAGI', 'NUTRISIONIS', 'Nutrisionis'],
        'Sarjana Terapan (STr.) Gizi dan Dietetika RPL' => ['PERSAGI', 'NUTRISIONIS', 'Nutrisionis'],
        'Diploma Tiga Gizi' => ['PERSAGI', 'NUTRISIONIS', 'Nutrisionis'],
        'Diploma Tiga Kesehatan Gigi' => ['PTGMI', 'TERAPIS GIGI DAN MULUT', 'Terapis Gigi dan Mulut'],
        'Diploma Tiga Farmasi' => ['PAFI', 'TENAGA VOKASI FARMASI', 'Tenaga Vokasi Farmasi'],
        'Diploma Tiga Teknologi Laboratorium Medis' => ['PATELKI', 'TENAGA TEKNOLOGI LABORATORIUM MEDIK', 'Tenaga Teknologi Laboratorium Medik'],
    ];

    public function run(): void
    {
        $id = [];
        foreach (self::OP as $singkat => $nama) {
            $id[$singkat] = OrganisasiProfesi::firstOrCreate(['singkatan' => $singkat], ['nama' => $nama])->id;
        }
        foreach (self::PRODI as $prodi => [$op, $judul, $profesi]) {
            // Hanya mengisi yang masih kosong: isian di Data Master tidak ditimpa.
            $p = Prodi::where('nama_singkat', $prodi)->first();
            if ($p && ! $p->organisasi_profesi_id) {
                $p->update(['organisasi_profesi_id' => $id[$op], 'sumpah_judul' => $judul, 'sumpah_profesi' => $profesi]);
            }
        }
    }
}
