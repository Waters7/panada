<?php

namespace Database\Seeders;

use App\Models\Jurusan;
use App\Models\Penandatangan;
use App\Models\PerguruanTinggi;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

/**
 * Data master dari berkas ijazah Gelombang 1 (Oktober 2026), SK Yudisium Tahap II, dan rekap tracer.
 * Yang belum diketahui dibiarkan null dan diisi admin di menu Data Master:
 * - kode prodi D3 Kebidanan
 * - ketua jurusan selain Keperawatan dan Kesehatan Lingkungan
 * - tanggal mulai jabatan (sementara 2025-01-01; sesuaikan dengan SK pengangkatan)
 */
class MasterSeeder extends Seeder
{
    public function run(): void
    {
        PerguruanTinggi::updateOrCreate(['kode_pt' => '405025'], [
            'nama' => 'Politeknik Kesehatan Kementerian Kesehatan Manado',
            'kota' => 'Manado',
        ]);

        $j = [];
        foreach (['Keperawatan', 'Kebidanan', 'Gizi', 'Kesehatan Lingkungan', 'Kesehatan Gigi', 'Farmasi', 'Teknologi Laboratorium Medis'] as $nama) {
            $j[$nama] = Jurusan::updateOrCreate(['nama' => $nama])->id;
        }

        // [jurusan, kode, nama singkat, nama resmi, jenjang, kelas, gelar, label rekap tracer, label kuesioner tracer, wajib sumpah]
        $prodi = [
            ['Keperawatan', '14901', 'Profesi Ners', 'Program Studi Pendidikan Profesi Ners Program Profesi', 'Profesi', 'Reguler', 'Ners (Ns.)', 'NERS', '(Profesi) Pendidikan Profesi Ners', true],
            ['Keperawatan', '14301', 'Sarjana Terapan (STr.) Keperawatan', 'Program Studi Keperawatan Program Sarjana Terapan', 'STr', 'Reguler', 'Sarjana Terapan Keperawatan (S.Tr.Kep.)', 'D4', '(D4) Keperawatan', false],
            ['Keperawatan', '13331', 'Sarjana Terapan (STr.) Promosi Kesehatan', 'Program Studi Promosi Kesehatan Program Sarjana Terapan', 'STr', 'Reguler', 'Sarjana Terapan Kesehatan (S.Tr.Kes.)', 'PROMKES', '(D4) Promosi Kesehatan', false],
            ['Keperawatan', '14401', 'Diploma Tiga Keperawatan', 'Program Studi Keperawatan Program Diploma Tiga', 'D3', 'Reguler', 'Ahli Madya Keperawatan (A.Md.Kep.)', 'D3', '(D3) Keperawatan', false],
            ['Kebidanan', '15401', 'Diploma Tiga Kebidanan', 'Program Studi Kebidanan Program Diploma Tiga', 'D3', 'Reguler', 'Ahli Madya Kebidanan (A.Md.Keb.)', 'D3', '(D3) Kebidanan', false],
            ['Kebidanan', '15301', 'Sarjana Terapan (STr.) Kebidanan RPL', 'Program Studi Kebidanan Program Sarjana Terapan', 'STr', 'RPL', 'Sarjana Terapan Kebidanan (S.Tr.Keb.)', 'D4 RPL', '(D4) Kebidanan', false],
            ['Kesehatan Lingkungan', '13351', 'Sarjana Terapan (STr.) Sanitasi Lingkungan', 'Program Studi Sanitasi Lingkungan Program Sarjana Terapan', 'STr', 'Reguler', 'Sarjana Terapan Kesehatan (S.Tr.Kes.)', 'D4', '(D4) Sanitasi Lingkungan', false],
            ['Kesehatan Lingkungan', '13451', 'Diploma Tiga Sanitasi', 'Program Studi Sanitasi Program Diploma Tiga', 'D3', 'Reguler', 'Ahli Madya Kesehatan (A.Md.Kes.)', 'D3', '(D3) Sanitasi', false],
            ['Kesehatan Lingkungan', '13351', 'Sarjana Terapan (STr.) Sanitasi Lingkungan RPL', 'Program Studi Sanitasi Lingkungan Program Sarjana Terapan', 'STr', 'RPL', 'Sarjana Terapan Kesehatan (S.Tr.Kes.)', 'D4 RPL', '(D4) Sanitasi Lingkungan', false],
            ['Gizi', '13311', 'Sarjana Terapan (STr.) Gizi dan Dietetika', 'Program Studi Gizi dan Dietetika Program Sarjana Terapan', 'STr', 'Reguler', 'Sarjana Terapan Gizi dan Dietetika (S.Tr.Gz.)', 'D4', '(D4) Gizi dan Dietetika', false],
            ['Gizi', '13411', 'Diploma Tiga Gizi', 'Program Studi Gizi Program Diploma Tiga', 'D3', 'Reguler', 'Ahli Madya Gizi (A.Md.Gz.)', 'D3', '(D3) Gizi', false],
            ['Gizi', '13311', 'Sarjana Terapan (STr.) Gizi dan Dietetika RPL', 'Program Studi Gizi dan Dietetika Program Sarjana Terapan', 'STr', 'RPL', 'Sarjana Terapan Gizi dan Dietetika (S.Tr.Gz.)', 'D4 RPL', '(D4) Gizi dan Dietetika', false],
            ['Kesehatan Gigi', '12402', 'Diploma Tiga Kesehatan Gigi', 'Program Studi Kesehatan Gigi Program Diploma Tiga', 'D3', 'Reguler', 'Ahli Madya Kesehatan (A.Md.Kes.)', 'D3 REG', '(D3) Kesehatan Gigi', false],
            ['Farmasi', '48401', 'Diploma Tiga Farmasi', 'Program Studi Farmasi Program Diploma Tiga', 'D3', 'Reguler', 'Ahli Madya Farmasi (A.Md.Farm.)', 'D3 REG', '(D3) Farmasi', false],
            ['Teknologi Laboratorium Medis', '13453', 'Diploma Tiga Teknologi Laboratorium Medis', 'Program Studi Teknologi Laboratorium Medis Program Diploma Tiga', 'D3', 'Reguler', 'Ahli Madya Kesehatan (A.Md.Kes.)', 'D3 REG', '(D3) Teknologi Laboratorium Medis', false],
        ];

        foreach ($prodi as $urut => [$jur, $kode, $singkat, $resmi, $jenjang, $kelas, $gelar, $rekap, $kuesioner, $sumpah]) {
            Prodi::updateOrCreate(['nama_singkat' => $singkat], [
                'jurusan_id' => $j[$jur],
                'kode_prodi' => $kode,
                'nama_resmi' => $resmi,
                'jenjang' => $jenjang,
                'kelas' => $kelas,
                'gelar' => $gelar,
                'label_rekap_tracer' => $rekap,
                'label_tracer_kuesioner' => $kuesioner,
                'wajib_sumpah' => $sumpah,
                'urutan' => $urut + 1,
            ]);
        }

        $mulai = '2025-01-01';
        Penandatangan::updateOrCreate(['jabatan' => 'direktur', 'nip' => '19710404 199403 1 002'], [
            'nama_gelar' => 'Dr. Hanung Prasetya, S.Kp., M.Si.', 'mulai' => $mulai,
        ]);
        Penandatangan::updateOrCreate(['jabatan' => 'kajur', 'nip' => '19750419 199903 1 002'], [
            'jurusan_id' => $j['Keperawatan'], 'nama_gelar' => 'Maykel Alfian Kiling, S.Pd., S.Kep., Ns., M.Kep.', 'mulai' => $mulai,
        ]);
        Penandatangan::updateOrCreate(['jabatan' => 'kajur', 'nip' => '19770922 200212 1 001'], [
            'jurusan_id' => $j['Kesehatan Lingkungan'], 'nama_gelar' => 'Steven Jacub Soenjono, SKM., M.Sc.', 'mulai' => $mulai,
        ]);
    }
}
