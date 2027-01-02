<?php

use App\Support\PanduanPetugas;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([MasterSeeder::class, PeranSeeder::class]));

it('menampilkan panduan sesuai hak akses', function () {
    $kunci = fn ($u) => array_column(PanduanPetugas::untuk($u), 'kunci');
    $jurusan = petugas('admin_jurusan', 'Gizi');
    expect($kunci(petugas('admin_direktorat')))->toBe(['draft', 'pin', 'cetak', 'terima', 'wisuda', 'sumpah'])
        ->and($kunci($jurusan))->toBe(['draft', 'pin'])
        ->and($kunci(petugas('pimpinan')))->toBe([])
        ->and($kunci(null))->toBe([]);

    $this->actingAs($jurusan)->get(route('admin.verifikasi'))->assertOk()->assertSee('Tuntun saya')->assertSee('Verifikasi draft')->assertDontSee('Setting sumpah profesi');
    $this->actingAs(petugas('pimpinan'))->get(route('admin.status'))->assertOk()->assertDontSee('Tuntun saya');
});

it('hanya menunjuk halaman dan bagian yang benar-benar ada', function () {
    $tampilan = collect(File::allFiles(resource_path('views')))->map(fn ($f) => $f->getContents())->implode('');
    foreach (PanduanPetugas::DAFTAR as [, , , $langkah]) {
        foreach ($langkah as $l) {
            expect(Route::has($l['rute']))->toBeTrue($l['rute']);
            if ($l['tunjuk']) {
                expect(substr_count($tampilan, 'data-panduan="'.$l['tunjuk'].'"'))->toBe(1, $l['tunjuk']);
            }
        }
    }

    $this->actingAs(petugas('admin_direktorat'));
    foreach (['admin.cetak-ijazah' => ['cetak-uji', 'cetak-status', 'cetak-saring', 'cetak-pilih', 'cetak-tombol'], 'admin.status' => ['status-tahap'], 'admin.sumpah' => ['sumpah-saring'],
        'admin.sumpah.pengaturan' => ['sumpah-gelombang', 'sumpah-direktur', 'sumpah-surat', 'sumpah-rohaniwan', 'sumpah-op', 'sumpah-simpan'], 'admin.verifikasi' => ['draft-status', 'draft-cari'],
        'admin.isi-pin' => ['pin-saring', 'pin-tempel', 'pin-tabel', 'pin-simpan'], 'admin.tanda-terima' => ['terima-nim'], 'admin.tanda-terima.massal' => ['massal-saring']] as $rute => $bagian) {
        $h = $this->get(route($rute))->assertOk();
        foreach ($bagian as $b) {
            $h->assertSee('data-panduan="'.$b.'"', false);
        }
    }
});
