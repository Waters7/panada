<?php

namespace Database\Seeders;

use App\Enums\TahapIjazah;
use App\Models\GelombangYudisium;
use App\Models\Jurusan;
use App\Models\Lulusan;
use App\Models\TracerImport;
use App\Models\User;
use App\Services\TracerImporter;
use App\Services\YudisiumImporter;
use Illuminate\Database\Seeder;

/**
 * Data uji coba di localhost (FIKTIF). Jangan dijalankan di server produksi.
 *
 * Akun petugas uji (kata sandi semuanya: "password"):
 *   superadmin@panada.test      super_admin
 *   akademik@panada.test        admin_direktorat
 *   jurusan.kep@panada.test     admin_jurusan (Keperawatan)
 *   jurusan.gizi@panada.test    admin_jurusan (Gizi)
 *   tracer@panada.test          admin_tracer
 *   pimpinan@panada.test        pimpinan
 *
 * Lulusan uji: diimpor dari tests/fixtures/yudisium_contoh.xlsx (nama fiktif).
 *   contoh masuk: NIM 711430122002, tanggal lahir 22 Juli 2002
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['Super Admin', 'superadmin@panada.test', 'super_admin', null],
            ['Bagian Akademik', 'akademik@panada.test', 'admin_direktorat', null],
            ['Admin Jurusan Keperawatan', 'jurusan.kep@panada.test', 'admin_jurusan', 'Keperawatan'],
            ['Admin Jurusan Gizi', 'jurusan.gizi@panada.test', 'admin_jurusan', 'Gizi'],
            ['Admin Tracer', 'tracer@panada.test', 'admin_tracer', null],
            ['Pimpinan', 'pimpinan@panada.test', 'pimpinan', null],
        ];

        foreach ($akun as [$nama, $email, $peran, $jurusan]) {
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $nama,
                'password' => 'password',
                'jurusan_id' => $jurusan ? Jurusan::where('nama', $jurusan)->value('id') : null,
            ]);
            $u->forceFill(['email_verified_at' => now()])->save();
            $u->syncRoles([$peran]);
        }

        GelombangYudisium::updateOrCreate(['nama' => 'Tahap I', 'tahun_akademik' => '2025/2026'], [
            'nomor_sk' => 'HK.02.03/F.XXX/2950/2026 (contoh)',
            'tanggal_sk' => '2026-09-15',
            'tanggal_lulus' => '2026-09-15',
            'tanggal_ijazah' => '2026-10-02',
            'tanggal_wisuda' => '2026-10-02',
        ]);

        $tahap2 = GelombangYudisium::updateOrCreate(['nama' => 'Tahap II', 'tahun_akademik' => '2025/2026'], [
            'nomor_sk' => 'HK.02.03/F.XXX/3751/2026 (contoh)',
            'tanggal_sk' => '2026-12-07',
            'tanggal_lulus' => '2026-12-07',
            'tanggal_ijazah' => '2027-01-20',
            'tanggal_wisuda' => '2027-01-20',
            'batas_verifikasi' => '2026-12-31',
        ]);

        $berkas = base_path('tests/fixtures/yudisium_contoh.xlsx');
        if (is_file($berkas)) {
            app(YudisiumImporter::class)->impor($berkas, 'yudisium_contoh.xlsx', $tahap2, User::where('email', 'akademik@panada.test')->first());
            $this->contohSiapDiambil();
            $this->contohTracer();
        }
    }

    /** Ekspor tracer fiktif (tests/fixtures/tracer_contoh.xls) agar menu Tracer Study bisa dicoba. */
    public function contohTracer(): void
    {
        $berkas = base_path('tests/fixtures/tracer_contoh.xls');
        if (is_file($berkas) && ! TracerImport::exists()) {
            app(TracerImporter::class)->impor($berkas, 'Tracer_Poltekkes__09-12-2026.xls', User::where('email', 'tracer@panada.test')->first());
        }
    }

    /**
     * Dua lulusan Profesi Ners (fiktif) dibuat berstatus Siap diambil agar menu Tanda Terima bisa dicoba.
     * PIN uji mengikuti pola 405025 + kode prodi + tahun lulus.
     */
    public function contohSiapDiambil(): void
    {
        $oleh = ['tipe' => 'sistem', 'nama' => 'Data demo'];
        foreach (['711490125001' => '405025149012026000001', '711490125002' => '405025149012026000002'] as $nim => $pin) {
            $l = Lulusan::where('nim', $nim)->first();
            if (! $l || $l->tahap !== TahapIjazah::Diimpor) {
                continue;
            }
            $l->forceFill(['pin' => $pin, 'email' => "demo.{$nim}@example.com"])->save();
            $l->pindahTahap(TahapIjazah::SiapDiambil, $oleh, 'data demo uji coba lokal');
        }
    }
}
