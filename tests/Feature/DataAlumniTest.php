<?php

use App\Livewire\Admin\DataAlumni;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create([
        'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI',
        'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20', 'tanggal_wisuda' => '2026-12-17',
    ]);
    imporContoh();
    $this->l = Lulusan::with('prodi')->where('nim', '711430122002')->first();
    $this->l->update(['email' => 'alumni.uji@example.com', 'no_wa' => '6281234500001']);
    $this->l->forceFill(['nik' => '7171010101010001'])->save();
});

it('menampilkan data alumni per prodi dengan tanggal, kontak, NIK tersamar, dan status tracer', function () {
    Livewire::actingAs(petugas('admin_direktorat'))->test(DataAlumni::class)
        ->assertSee($this->l->nama)->assertSee($this->l->prodi->nama_singkat)
        ->assertSee('7 Desember 2026')->assertSee('17 Desember 2026')
        ->assertSee('alumni.uji@example.com')->assertSee('https://wa.me/6281234500001', false)
        ->assertSee('7171 •••• •••• 0001')->assertDontSee('7171010101010001')
        ->assertSee('Belum');
});

it('menampilkan NIK lengkap hanya untuk super admin dan admin tracer (lintas jurusan), tercatat', function () {
    foreach (['super_admin', 'admin_tracer'] as $peran) {
        Livewire::actingAs(petugas($peran))->test(DataAlumni::class)
            ->assertSee($this->l->nim)->assertSee('7171010101010001')->assertDontSee('7171 •••• •••• 0001');
    }
    expect(Activity::where('description', 'Membuka Data Alumni dengan NIK lengkap')->count())->toBe(2);

    $kep = petugas('admin_jurusan');
    $kep->forceFill(['jurusan_id' => $this->l->prodi->jurusan_id])->save();
    Livewire::actingAs($kep)->test(DataAlumni::class)->assertSee('7171 •••• •••• 0001')->assertDontSee('7171010101010001');
});

it('membatasi admin jurusan pada jurusannya dan bisa disaring', function () {
    $lain = Lulusan::whereHas('prodi', fn ($q) => $q->where('jurusan_id', '!=', $this->l->prodi->jurusan_id))->first();
    $kep = petugas('admin_jurusan');
    $kep->forceFill(['jurusan_id' => $this->l->prodi->jurusan_id])->save();

    $t = Livewire::actingAs($kep)->test(DataAlumni::class)->assertSee($this->l->nim);
    if ($lain) {
        $t->assertDontSee($lain->nim);
    }
    $t->set('tracer', 'sudah')->assertDontSee($this->l->nim)
        ->set('tracer', '')->set('cari', 'tidak-ada-nama-ini')->assertDontSee($this->l->nim);

    $this->actingAs($kep)->get(route('admin.data-alumni'))->assertOk()->assertSee('Data alumni');
    $this->actingAs(petugas('admin_tracer'))->get(route('admin.data-alumni'))->assertOk();
    $this->actingAs(petugas('pimpinan'))->get(route('admin.data-alumni'))->assertForbidden();
});
