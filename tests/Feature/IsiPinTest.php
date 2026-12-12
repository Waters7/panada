<?php

use App\Enums\TahapIjazah;
use App\Livewire\Admin\IsiPin;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create([
        'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI',
        'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20', 'batas_verifikasi' => '2026-12-10',
    ]);
    imporContoh();
    Lulusan::query()->update(['pin' => null, 'pin_hash' => null]);
    $this->l = Lulusan::with('prodi')->where('nim', '711430122002')->first();
    $this->jurusan = petugas('admin_jurusan');
    $this->jurusan->forceFill(['jurusan_id' => $this->l->prodi->jurusan_id])->save();
});

function pinUji(Lulusan $l, int $no): string
{
    return config('panada.kode_pt').$l->prodi->kode_prodi.'2026'.'2'.str_pad((string) $no, 5, '0', STR_PAD_LEFT);
}

it('mengisi banyak PIN sekaligus dan menandai yang salah tanpa menyimpannya', function () {
    $lain = Lulusan::with('prodi')->whereHas('prodi', fn ($q) => $q->where('jurusan_id', $this->l->prodi->jurusan_id))->where('id', '!=', $this->l->id)->take(3)->get();
    [$a, $b, $c] = [$lain[0], $lain[1], $lain[2]];

    Livewire::actingAs($this->jurusan)->test(IsiPin::class)
        ->assertSee($this->l->nim)
        ->set("pins.{$this->l->id}", pinUji($this->l, 1))
        ->set("pins.{$a->id}", pinUji($a, 2))
        ->set("pins.{$b->id}", '12345')                    // format salah
        ->set("pins.{$c->id}", pinUji($a, 2))              // kembar dengan baris lain
        ->call('simpan')
        ->assertSet('galat', fn ($g) => isset($g[$b->id], $g[$c->id]) && ! isset($g[$this->l->id]));

    expect($this->l->fresh()->pin)->toBe(pinUji($this->l, 1))
        ->and($b->fresh()->pin)->toBeNull()
        ->and($c->fresh()->pin)->toBeNull()
        ->and($this->l->riwayat()->where('kejadian', 'PIN diisi')->exists())->toBeTrue();
});

it('menempel NIM dan PIN dari Excel lalu menyimpan, dan menolak PIN yang sudah dipakai', function () {
    $pakai = Lulusan::with('prodi')->where('id', '!=', $this->l->id)->whereHas('prodi', fn ($q) => $q->where('kode_prodi', $this->l->prodi->kode_prodi))->first();
    $pakai?->forceFill(['pin' => pinUji($this->l, 7)])->save();

    $c = Livewire::actingAs($this->jurusan)->test(IsiPin::class)
        ->set('tempel', $this->l->nim."\t".pinUji($this->l, 7)."\n999999999\t".pinUji($this->l, 8))
        ->call('terapkanTempel')
        ->assertSet("pins.{$this->l->id}", pinUji($this->l, 7))
        ->assertSee('999999999');
    if ($pakai) {
        $c->call('simpan')->assertSet('galat', fn ($g) => str_contains($g[$this->l->id] ?? '', 'sudah dipakai'));
        expect($this->l->fresh()->pin)->toBeNull();
    }
});

it('tidak menampilkan lulusan jurusan lain atau yang sudah tercetak', function () {
    $lainJurusan = Lulusan::whereHas('prodi', fn ($q) => $q->where('jurusan_id', '!=', $this->l->prodi->jurusan_id))->first();
    $tercetak = Lulusan::whereHas('prodi', fn ($q) => $q->where('jurusan_id', $this->l->prodi->jurusan_id))->where('id', '!=', $this->l->id)->first();
    $tercetak->forceFill(['tahap' => TahapIjazah::Tercetak])->save();

    $t = Livewire::actingAs($this->jurusan)->test(IsiPin::class)->assertSee($this->l->nim)->assertDontSee($tercetak->nim);
    if ($lainJurusan) {
        $t->assertDontSee($lainJurusan->nim);
        $t->set("pins.{$lainJurusan->id}", '405025000002026200001')->call('simpan');
        expect($lainJurusan->fresh()->pin)->toBeNull();
    }
    $this->actingAs($this->jurusan)->get(route('admin.isi-pin'))->assertOk()->assertSee('Isi PIN ijazah');
});
