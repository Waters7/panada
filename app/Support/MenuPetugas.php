<?php

namespace App\Support;

use App\Enums\TahapIjazah;
use App\Models\Lulusan;
use App\Models\PerbaikanIjazah;
use App\Models\PermintaanBantuan;
use App\Models\TracerJawaban;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Menu samping petugas: dikelompokkan, disaring per peran (peran ganda digabung),
 * dengan angka pekerjaan yang menunggu (disimpan 60 detik per pengguna).
 */
class MenuPetugas
{
    /** Ikon garis 24×24 (atribut d untuk <path>). */
    public const IKON = [
        'dasbor' => 'M3 13h8V3H3zM13 21h8V11h-8zM3 21h8v-6H3zM13 3v6h8V3z',
        'verifikasi' => 'M9 12l2 2 4-4M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z',
        'status' => 'M4 6h16M4 12h16M4 18h10',
        'terima' => 'M20 12V8H6a2 2 0 0 1 0-4h12v4M4 6v12a2 2 0 0 0 2 2h14v-4M18 12a2 2 0 0 0 0 4h4v-4z',
        'perbaikan' => 'M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z',
        'tracer' => 'M3 3v18h18M7 15l4-4 3 3 5-6',
        'sumpah' => 'M12 2l2.4 4.9 5.4.8-3.9 3.8.9 5.4L12 14.3 7.2 16.9l.9-5.4L4.2 7.7l5.4-.8z',
        'buku' => 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5zM4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5',
        'impor' => 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3',
        'master' => 'M12 3c4.97 0 9 1.34 9 3s-4.03 3-9 3-9-1.34-9-3 4.03-3 9-3zM3 6v12c0 1.66 4.03 3 9 3s9-1.34 9-3V6M3 12c0 1.66 4.03 3 9 3s9-1.34 9-3',
        'pengguna' => 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
        'akun' => 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z',
        'cetak' => 'M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z',
        'sandi' => 'M7 11V7a5 5 0 0 1 10 0v4M5 11h14v10H5z',
        'bantuan' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01',
        'pin' => 'M4 7h16M4 12h16M4 17h10M17 15l2 2 3-4',
        'notifikasi' => 'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0',
    ];

    /** @return list<array{judul: string, item: list<array{rute: string, label: string, ikon: string, lencana: int, kata: string}>}> */
    public static function untuk(?User $u): array
    {
        if (! $u) {
            return [];
        }
        $boleh = fn (array $peran) => $u->hasAnyRole($peran);
        $lencana = self::lencana($u);
        $SDJP = ['super_admin', 'admin_direktorat', 'admin_jurusan', 'pimpinan'];
        $SDJ = ['super_admin', 'admin_direktorat', 'admin_jurusan'];
        $SD = ['super_admin', 'admin_direktorat'];

        $grup = [
            'Utama' => [
                [$SDJP, 'admin.dasbor', 'Dasbor', 'dasbor', 'ringkasan grafik rekap'],
            ],
            'Ijazah' => [
                [$SDJ, 'admin.bantuan', 'Permintaan Bantuan', 'bantuan', 'tolong tiket keluhan login tidak bisa masuk'],
                [$SDJ, 'admin.verifikasi', 'Verifikasi Draft', 'verifikasi', 'setujui kembalikan draft jurusan'],
                [$SDJ, 'admin.isi-pin', 'Isi PIN Ijazah', 'pin', 'nomor ijazah nasional pisn massal tempel excel'],
                [$SDJP, 'admin.status', $u->akademik() ? 'Status Ijazah' : 'Status Cetak', 'status', 'cetak tahap ttd'],
                [$SD, 'admin.cetak-draft', 'Cetak Draft', 'cetak', 'print draft ijazah watermark gelombang'],
                [$SD, 'admin.tanda-terima', 'Tanda Terima', 'terima', 'serah ambil wisuda'],
                [$SD, 'admin.perbaikan', 'Perbaikan Ijazah', 'perbaikan', 'salah ralat pin baru'],
            ],
            'Alumni' => [
                [$SDJ, 'admin.data-alumni', 'Data Alumni', 'pengguna', 'daftar lulusan nik kontak whatsapp email tracer yudisium wisuda'],
                [['super_admin', 'admin_direktorat', 'admin_tracer'], 'admin.tracer', 'Tracer Study', 'tracer', 'kuesioner pengingat rekap'],
                [$SD, 'admin.sumpah', 'Sumpah Profesi', 'sumpah', 'naskah cetak alumni gelombang'],
                [$SD, 'admin.sumpah.pengaturan', 'Format Sumprof', 'master', 'pengaturan rohaniwan organisasi profesi tanda tangan direktur nomor'],
                [null, 'buku.rak', 'Buku Alumni', 'buku', 'wisuda angkatan foto'],
            ],
            'Data' => [
                [$SDJ, 'admin.impor', 'Impor Yudisium', 'impor', 'excel unggah sk'],
                [$SDJP, 'admin.master', 'Data Master', 'master', 'prodi jurusan penandatangan gelombang'],
            ],
            'Pengaturan' => [
                [['super_admin'], 'admin.pengguna', 'Pengguna', 'pengguna', 'akun petugas peran nip'],
                [['super_admin'], 'admin.notifikasi', 'Notifikasi Email & WA', 'notifikasi', 'smtp token wa fonnte gmail'],
                [null, 'security.edit', 'Ganti Kata Sandi', 'sandi', 'password sandi ubah ganti 2fa'],
                [null, 'profile.edit', 'Profil Akun', 'akun', 'profil nama email'],
            ],
        ];

        $hasil = [];
        foreach ($grup as $judul => $isi) {
            $item = [];
            foreach ($isi as [$peran, $rute, $label, $ikon, $kata]) {
                if ($peran === null || $boleh($peran)) {
                    $item[] = ['rute' => $rute, 'label' => $label, 'ikon' => $ikon, 'lencana' => $lencana[$rute] ?? 0, 'kata' => $kata];
                }
            }
            if ($item) {
                $hasil[] = ['judul' => $judul, 'item' => $item];
            }
        }

        return $hasil;
    }

    /** Angka pekerjaan menunggu per menu. @return array<string, int> */
    public static function lencana(User $u): array
    {
        return Cache::remember("menu-lencana:{$u->id}", 60, function () use ($u) {
            $n = [];
            if ($u->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_jurusan'])) {
                $n['admin.isi-pin'] = $u->batasiLulusan(Lulusan::query())->whereNull('pin_hash')->where('tahap', '<', TahapIjazah::Tercetak->value)->count();
                $n['admin.bantuan'] = PermintaanBantuan::untuk($u)->where('status', 'baru')->count();
                $n['admin.verifikasi'] = $u->batasiLulusan(Lulusan::query())->where('tahap', TahapIjazah::DikirimLulusan->value)->count();
            }
            if ($u->hasAnyRole(['super_admin', 'admin_direktorat'])) {
                $n['admin.tanda-terima'] = Lulusan::where('tahap', TahapIjazah::SiapDiambil->value)->count();
                $n['admin.perbaikan'] = PerbaikanIjazah::berjalan()->count();
            }
            if ($u->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_tracer'])) {
                $n['admin.tracer'] = TracerJawaban::where('perlu_konfirmasi', true)->count();
            }

            return $n;
        });
    }
}
