<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Katalog hak akses petugas (spatie/laravel-permission, guard web) dan pemetaan bawaannya ke peran.
 * Super admin selalu boleh semua (Gate::before di AppServiceProvider), sehingga tidak bisa terkunci.
 * Peran & hak akses diatur super admin di menu Pengaturan → Hak Akses.
 */
class HakAkses
{
    /** @var array<string, array<string, array{0: string, 1: string}>> grup => [kunci => [label, keterangan]] */
    public const DAFTAR = [
        'Umum' => [
            'dasbor.lihat' => ['Dasbor', 'Dasbor monitoring ijazah dan pengingat PIN.'],
            'jurusan.semua' => ['Semua jurusan', 'Melihat lulusan semua jurusan. Tanpa ini, hanya jurusan pada akun petugas.'],
        ],
        'Verifikasi & data lulusan' => [
            'verifikasi.kelola' => ['Verifikasi draft & profil lulusan', 'Daftar verifikasi, profil lulusan, berkas, cari cepat, setujui/kembalikan.'],
            'bantuan.kelola' => ['Permintaan bantuan', 'Menanggapi permintaan bantuan dari halaman publik.'],
            'kuota.tambah' => ['Tambah kuota tampil draft', 'Menambah kesempatan lulusan membuka draft (+1, alasan wajib, tercatat).'],
            'pin.isi' => ['Isi PIN ijazah', 'Mengisi PIN satuan maupun massal sebelum ijazah tercetak.'],
            'alumni.data' => ['Data alumni', 'Tabel data alumni per prodi.'],
            'alumni.nik' => ['Lihat NIK lengkap', 'NIK utuh di Data Alumni (untuk diisikan ke portal tracer SATUSEHAT). Tanpa ini NIK tersamar.'],
            'calon.input' => ['Input calon wisudawan', 'Mengisi dan mengajukan calon wisudawan (dibatasi jurusan akun).'],
            'calon.validasi' => ['Validasi calon wisudawan', 'Menyetujui calon menjadi lulusan atau mengembalikannya ke jurusan.'],
            'impor.yudisium' => ['Impor yudisium', 'Mengunggah Excel SK yudisium langsung ke data lulusan (tanpa validasi calon).'],
        ],
        'Ijazah (akademik)' => [
            'status.lihat' => ['Status ijazah', 'Melihat status cetak dan tahap ijazah.'],
            'tahap.ubah' => ['Ubah tahap ijazah', 'Ubah tahap satuan/massal dan koreksi data setelah ijazah tercetak.'],
            'ijazah.cetak' => ['Cetak ijazah & draft', 'Cetak ijazah satuan/per prodi, halaman uji, cetak draft massal.'],
            'tanda_terima.kelola' => ['Tanda terima', 'Mencatat ijazah diterima (satuan dan wisuda massal).'],
            'perbaikan.kelola' => ['Perbaikan ijazah', 'Pengajuan dan lembar perbaikan ijazah.'],
        ],
        'Alumni' => [
            'tracer.kelola' => ['Tracer study', 'Rekap, konfirmasi, dan pengingat tracer study.'],
            'survei.lihat' => ['Survei mitra', 'Melihat hasil survei kepuasan institusi mitra luar negeri.'],
            'survei.kelola' => ['Kelola survei mitra', 'Membuka/menutup survei dan menghapus jawaban; melihat semua jurusan.'],
            'sumpah.kelola' => ['Sumpah profesi', 'Acara, naskah, dan format sumpah profesi.'],
            'buku.kelola' => ['Kelola buku alumni', 'Mengatur tampilan dan isi buku alumni.'],
        ],
        'Data master & pengaturan' => [
            'master.lihat' => ['Lihat data master', 'Prodi, jurusan, penandatangan, gelombang.'],
            'master.ubah' => ['Ubah data master', 'Mengubah data master dan gelombang.'],
            'pengguna.kelola' => ['Pengguna', 'Membuat akun petugas, memberi peran, setel ulang kata sandi.'],
            'hakakses.atur' => ['Hak akses & peran', 'Mengatur peran dan hak aksesnya (halaman ini).'],
            'notifikasi.atur' => ['Notifikasi email & WA', 'Pengaturan SMTP dan gateway WhatsApp.'],
            'integrasi.kelola' => ['Integrasi aplikasi', 'Membuat dan mematikan token API untuk aplikasi lain.'],
        ],
    ];

    /** Pemetaan bawaan (sama dengan aturan akses sebelum halaman Hak Akses ada). Super admin tidak perlu didaftar. */
    public const BAWAAN = [
        'admin_direktorat' => [
            'dasbor.lihat', 'jurusan.semua', 'verifikasi.kelola', 'bantuan.kelola', 'kuota.tambah', 'pin.isi', 'alumni.data',
            'calon.input', 'calon.validasi', 'impor.yudisium', 'status.lihat', 'tahap.ubah', 'ijazah.cetak', 'tanda_terima.kelola', 'perbaikan.kelola',
            'tracer.kelola', 'survei.lihat', 'survei.kelola', 'sumpah.kelola', 'buku.kelola', 'master.lihat', 'master.ubah',
        ],
        'admin_jurusan' => [
            'dasbor.lihat', 'verifikasi.kelola', 'bantuan.kelola', 'kuota.tambah', 'pin.isi', 'alumni.data',
            'calon.input', 'status.lihat', 'survei.lihat', 'master.lihat',
        ],
        'admin_tracer' => ['tracer.kelola', 'survei.lihat', 'survei.kelola', 'alumni.data', 'alumni.nik'],   // modul tracer tidak dibatasi jurusan; tanpa "Semua jurusan" agar tracer + admin jurusan tetap terbatas
        'pimpinan' => ['dasbor.lihat', 'jurusan.semua', 'status.lihat', 'survei.lihat', 'master.lihat'],
    ];

    /** @return array<string, string> kunci => label */
    public static function semua(): array
    {
        return collect(self::DAFTAR)->flatMap(fn ($isi) => collect($isi)->map(fn ($v) => $v[0]))->all();
    }

    public static function label(string $kunci): string
    {
        return self::semua()[$kunci] ?? $kunci;
    }

    /** Label tampilan peran: peran bawaan memakai User::PERAN, peran buatan memakai namanya. */
    public static function labelPeran(string $nama): string
    {
        return User::PERAN[$nama] ?? $nama;
    }

    public static function peranSistem(string $nama): bool
    {
        return array_key_exists($nama, User::PERAN);
    }

    /**
     * Pasang peran bawaan & semua hak akses (idempoten). Hak akses yang BARU dibuat diberikan ke peran bawaannya;
     * yang sudah ada tidak disentuh, agar pengaturan super admin tidak tertimpa saat deploy.
     */
    public static function pasang(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $peran = [];
        foreach (array_keys(User::PERAN) as $nama) {
            $peran[$nama] = Role::findOrCreate($nama, 'web');
        }

        foreach (array_keys(self::semua()) as $kunci) {
            $p = Permission::where('name', $kunci)->where('guard_name', 'web')->first();
            if ($p) {
                continue;
            }
            $p = Permission::create(['name' => $kunci, 'guard_name' => 'web']);
            foreach (self::BAWAAN as $nama => $daftar) {
                if (in_array($kunci, $daftar, true)) {
                    $peran[$nama]->givePermissionTo($p);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
