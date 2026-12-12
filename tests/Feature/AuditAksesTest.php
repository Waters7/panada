<?php

use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

/*
 * Audit hak akses (CLAUDE.md aturan 6). Matriks ini juga didokumentasikan di docs/PANDUAN-ADMIN.md.
 * s = super_admin, d = admin_direktorat, j = admin_jurusan, t = admin_tracer, p = pimpinan.
 */
const MATRIKS = [
    'admin.dasbor' => 'sdjp',
    'admin.status' => 'sdjp',
    'admin.master' => 'sdjp',
    'admin.verifikasi' => 'sdj',
    'admin.impor' => 'sdj',
    'admin.cetak.uji' => 'sd',
    'admin.tanda-terima' => 'sd',
    'admin.perbaikan' => 'sd',
    'admin.sumpah' => 'sd',
    'admin.tracer' => 'sdt',
    'admin.pengguna' => 's',
];

const PERAN = ['s' => 'super_admin', 'd' => 'admin_direktorat', 'j' => 'admin_jurusan', 't' => 'admin_tracer', 'p' => 'pimpinan'];

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create(['nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20']);
});

it('memberi akses menu petugas sesuai matriks peran', function (string $kode) {
    $u = petugas(PERAN[$kode], $kode === 'j' ? 'Keperawatan' : null);
    $this->actingAs($u);

    foreach (MATRIKS as $rute => $boleh) {
        $r = $this->get(route($rute));
        $status = $r->getStatusCode();
        if (str_contains($boleh, $kode)) {
            expect($status)->toBe(200, PERAN[$kode]." seharusnya bisa membuka {$rute}");
        } elseif ($rute === 'admin.dasbor') {
            $r->assertRedirect(route('admin.tracer'));
        } else {
            expect($status)->toBe(403, PERAN[$kode]." seharusnya ditolak di {$rute} (dapat {$status})");
        }
    }
})->with(array_keys(PERAN));

it('menolak tamu dan lulusan di semua menu petugas', function () {
    foreach (array_keys(MATRIKS) as $rute) {
        $this->get(route($rute))->assertRedirect(route('login'));
    }
    imporContoh();
    $this->actingAs(Lulusan::first(), 'lulusan');
    foreach (array_keys(MATRIKS) as $rute) {
        expect($this->get(route($rute))->getStatusCode())->toBeIn([302, 403]);
    }
});

it('memastikan setiap rute admin dilindungi auth, 2FA, dan peran', function () {
    $tanpa = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.'))
        ->reject(function ($r) {
            $mw = $r->gatherMiddleware();

            return in_array('auth', $mw, true) && in_array('wajib2fa', $mw, true)
                && collect($mw)->contains(fn ($m) => str_starts_with((string) $m, 'role:'));
        })
        ->map(fn ($r) => $r->getName())->values()->all();

    expect($tanpa)->toBe([]);
});
