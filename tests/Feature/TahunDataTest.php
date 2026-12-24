<?php

use App\Enums\TahapIjazah;
use App\Livewire\Admin\DataAlumni;
use App\Livewire\Admin\DataMaster;
use App\Livewire\Admin\TahunData;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Support\TahunAktif;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Console\QueuedCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create(['nama' => 'Tahap I', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-1', 'tanggal_lulus' => '2026-09-15', 'tanggal_ijazah' => '2026-10-02', 'draft_dibuka' => true]);
    GelombangYudisium::create(['nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-2', 'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2026-12-17', 'draft_dibuka' => true]);
    imporContoh();
    $this->dir = petugas('admin_direktorat');
});

it('menyiapkan wadah 2027 sekali saja tanpa mengubah tampilan dan data 2026', function () {
    $lulusan = Lulusan::count();
    Livewire::actingAs($this->dir)->test(TahunData::class)->assertSet('tahun', 2026)->call('siapkan')->assertSet('tahun', 2027)
        ->call('siapkan')->assertSee('sudah ada');

    $baru = GelombangYudisium::whereYear('tanggal_lulus', 2027)->orderBy('tanggal_lulus')->get();
    expect($baru->pluck('nama')->all())->toBe(['Tahap I', 'Tahap II'])->and($baru[0]->tahun_akademik)->toBe('2026/2027')
        ->and($baru->every(fn ($g) => $g->tanggal_sementara && $g->calon() && ! $g->draft_dibuka))->toBeTrue()
        ->and(TahunAktif::ambil())->toBe(2026)->and(Lulusan::count())->toBe($lulusan);

    $this->get(route('beranda'))->assertOk()->assertSee('SK Yudisium Tahap II')->assertViewHas('tahun', 2026)
        ->assertViewHas('semuaGelombang', fn ($g) => $g->every(fn ($x) => ! $x->tanggal_sementara));
    Livewire::actingAs($this->dir)->test(DataAlumni::class)->assertSet('tahun', 2026);
});

it('tetap membuka data 2026 setelah 2027 dijadikan tahun aktif', function () {
    $l = Lulusan::with('gelombang')->first();
    Livewire::actingAs($this->dir)->test(TahunData::class)->call('siapkan')->call('jadikanAktif', 2027);
    expect(TahunAktif::ambil())->toBe(2027);

    $this->actingAs(petugas('super_admin'));
    foreach (['admin.dasbor', 'admin.data-alumni', 'admin.monitoring-tanda-terima', 'admin.tracer', 'admin.tahun-data', 'admin.verifikasi'] as $rute) {
        $this->get(route($rute))->assertOk();
        $this->get(route($rute, ['tahun' => 2026]))->assertOk();
    }
    foreach (['admin.status', 'admin.checklist', 'admin.cetak-ijazah', 'admin.cetak-draft', 'admin.isi-pin', 'admin.impor', 'admin.calon', 'admin.sumpah', 'admin.sumpah.pengaturan', 'admin.tanda-terima.massal', 'buku.rak'] as $rute) {
        if (Route::has($rute)) {
            $this->get(route($rute))->assertOk();
        }
    }
    $this->get(route('beranda'))->assertOk();
    $this->get(route('admin.lulusan', $l))->assertOk()->assertSee($l->nama);
    $this->get(route('buku.baca', [2026, 1]))->assertOk();
    Livewire::test(DataAlumni::class)->set('tahun', 2026)->assertSee($l->nama);
    $this->actingAs($l, 'lulusan')->get(route('lulusan.draft'))->assertOk();
});

it('merinci sisa pekerjaan dan membatasi admin jurusan', function () {
    [$a, $b] = Lulusan::take(2)->get();
    $a->forceFill(['tahap' => TahapIjazah::Diterima])->save();
    $b->forceFill(['tahap' => TahapIjazah::SiapDiambil])->save();
    Livewire::actingAs($this->dir)->test(TahunData::class)->assertDontSee($a->nim)->set('sisa', 'ambil')->assertSee($b->nim)
        ->assertViewHas('belum', fn ($c) => $c->count() === 1)->call('ekspor')->assertFileDownloaded('panada-rekap-2026.xlsx');

    Livewire::actingAs(petugas('admin_jurusan', 'Keperawatan'))->test(TahunData::class)
        ->assertViewHas('belum', fn ($c) => $c->every(fn ($x) => $x['l']->prodi->jurusan->nama === 'Keperawatan'))
        ->assertDontSee('Buat arsip')->call('siapkan')->assertForbidden();
    Livewire::actingAs(petugas('pimpinan'))->test(TahunData::class)->call('arsipkan', 2026)->assertForbidden();
});

it('mengantrekan arsip dan menolak tahun yang tidak sah', function () {
    Queue::fake();
    Livewire::actingAs($this->dir)->test(TahunData::class)->call('arsipkan', 2026)->assertSee('sedang dibuat');
    Queue::assertPushed(QueuedCommand::class, 1);
    $this->artisan('panada:cadangan', ['--arsip' => '../x'])->assertFailed();
});

it('menahan nomor SK dan draft selama tanggal masih perkiraan', function () {
    Livewire::actingAs($this->dir)->test(TahunData::class)->call('siapkan');
    $g = GelombangYudisium::whereYear('tanggal_lulus', 2027)->first();
    Livewire::actingAs($this->dir)->test(DataMaster::class)->assertSee('2027, tanggal belum ditetapkan')->call('ubahGel', $g->id)
        ->set('gel.nomor_sk', 'SK-2027')->call('simpanGel')->assertHasErrors('gel.tanggal_sementara')
        ->set('gel.tanggal_sementara', false)->set('gel.tanggal_lulus', '2027-09-20')->call('simpanGel')->assertHasNoErrors();
    expect($g->fresh()->tanggal_sementara)->toBeFalse()->and($g->fresh()->nomor_sk)->toBe('SK-2027');
});
