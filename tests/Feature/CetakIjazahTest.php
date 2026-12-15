<?php

use App\Enums\TahapIjazah;
use App\Livewire\Admin\CetakIjazah;
use App\Livewire\Admin\ChecklistGelombang;
use App\Models\CetakBatch;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Services\IjazahPdf;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create([
        'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI',
        'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20',
    ]);
    imporContoh();
    $this->akademik = petugas('admin_direktorat');

    // Dua lulusan disetujui & lengkap, satu disetujui tanpa PIN, sisanya belum diverifikasi.
    [$this->a, $this->b, $this->tanpaPin, $this->belum] = Lulusan::with('prodi')->whereHas('prodi', fn ($q) => $q->whereNotNull('kode_prodi'))->orderBy('id')->limit(4)->get()->all();
    foreach ([$this->a, $this->b] as $i => $l) {
        $l->forceFill(['tahap' => TahapIjazah::DisetujuiJurusan, 'nik' => '717101010101000'.$i, 'pin' => '405025'.$l->prodi->kode_prodi.'2026'.'90000'.$i])->save();
    }
    $this->tanpaPin->forceFill(['tahap' => TahapIjazah::DisetujuiJurusan, 'pin' => null])->save();
    $this->belum->forceFill(['tahap' => TahapIjazah::Diimpor])->save();
});

it('membuat PDF ijazah A4 lanskap 297 x 210 mm, satu halaman per lulusan', function () {
    $pdf = app(IjazahPdf::class)->buat([$this->a, $this->b]);

    preg_match_all('/\/MediaBox \[0 0 ([\d.]+) ([\d.]+)\]/', $pdf, $m);
    foreach ($m[1] as $i => $lebar) {
        expect(round($lebar * 25.4 / 72))->toBe(297.0)->and(round($m[2][$i] * 25.4 / 72))->toBe(210.0);
    }
    expect(preg_match_all('/\/Type \/Page\b(?!s)/', $pdf))->toBe(2)->and($pdf)->toContain('/PrintScaling /None');
});

it('menampilkan yang sudah disetujui jurusan menurut status cetak', function () {
    Livewire::actingAs($this->akademik)->test(CetakIjazah::class)
        ->assertSee($this->a->nim)->assertSee($this->b->nim)->assertDontSee($this->tanpaPin->nim)->assertDontSee($this->belum->nim)
        ->set('status', 'kurang')->assertSee($this->tanpaPin->nim)->assertSee('PIN kosong')->assertDontSee($this->a->nim)
        ->set('status', 'sudah')->assertDontSee($this->a->nim);

    $this->actingAs(petugas('admin_jurusan'))->get(route('admin.cetak-ijazah'))->assertForbidden();
    $this->post(route('admin.cetak-ijazah.cetak'), ['ids' => [$this->a->id]])->assertForbidden();
});

it('mencetak massal, mencatat, dan melewati yang belum boleh', function () {
    $this->actingAs($this->akademik)
        ->post(route('admin.cetak-ijazah.cetak'), ['ids' => [$this->a->id, $this->b->id, $this->tanpaPin->id, $this->belum->id]])
        ->assertRedirect(route('admin.cetak-ijazah.pdf', $batch = CetakBatch::sole()));

    expect($batch->cetak()->count())->toBe(2)
        ->and($this->a->fresh()->tahap)->toBe(TahapIjazah::Tercetak)
        ->and($this->tanpaPin->fresh()->tahap)->toBe(TahapIjazah::DisetujuiJurusan)
        ->and($this->belum->fresh()->tahap)->toBe(TahapIjazah::Diimpor);

    // Muat ulang PDF tidak menambah hitungan cetak; kiriman ulang formulir ditolak.
    $this->get(route('admin.cetak-ijazah.pdf', $batch))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('admin.cetak-ijazah.pdf', $batch))->assertOk();
    $this->post(route('admin.cetak-ijazah.cetak'), ['ids' => [$this->a->id]])->assertSessionHas('galat');
    expect($this->a->cetak()->count())->toBe(1);

    $this->actingAs(petugas('super_admin'))->get(route('admin.cetak-ijazah.pdf', $batch))->assertForbidden();
    $this->travel(13)->hours();
    $this->actingAs($this->akademik)->get(route('admin.cetak-ijazah.pdf', $batch))->assertStatus(410);
});

it('cetak ulang wajib alasan dan cetakan ketiga hanya super admin', function () {
    $kirim = fn ($u, array $ubah = []) => $this->actingAs($u)->post(route('admin.cetak-ijazah.cetak'), ['ids' => [$this->a->id], 'ulang' => '1', 'alasan_ulang' => 'Salah posisi', ...$ubah]);
    $this->actingAs($this->akademik)->post(route('admin.cetak-ijazah.cetak'), ['ids' => [$this->a->id]]);

    $kirim($this->akademik, ['alasan_ulang' => ''])->assertSessionHasErrors('alasan_ulang');
    $kirim($this->akademik)->assertSessionMissing('galat');
    expect($this->a->cetak()->count())->toBe(2);
    $kirim($this->akademik)->assertSessionHas('galat');
    $super = petugas('super_admin');
    $kirim($super)->assertSessionMissing('galat');
    expect($this->a->cetak()->count())->toBe(3)->and($this->a->cetak()->where('cetakan_ke', 3)->sole()->disetujui_oleh)->toBe($super->id);
});

it('menunjukkan lulusan yang dicari ada di status cetak lain', function () {
    $this->a->cetak()->create(['cetakan_ke' => 1, 'user_id' => $this->akademik->id, 'dicetak_at' => now()]);
    $this->a->forceFill(['tahap' => TahapIjazah::Tercetak])->save();

    Livewire::actingAs($this->akademik)->test(CetakIjazah::class)
        ->set('cari', $this->a->nim)->assertSee('Lihat 1 sudah dicetak')
        ->set('status', 'sudah')->assertSee($this->a->nama);
});

it('menampilkan checklist per gelombang dengan langkah berikutnya, dibatasi jurusan', function () {
    $this->b->forceFill(['tahap' => TahapIjazah::Diterima])->save();
    $lain = GelombangYudisium::create(['nama' => 'Gelombang Kosong', 'tahun_akademik' => '2026/2027', 'tanggal_lulus' => '2027-05-01']);

    Livewire::actingAs($this->akademik)->test(ChecklistGelombang::class)
        ->assertSee('Tahap II')->assertDontSee($lain->nama)
        ->assertSee('Cetak ijazah')->assertSee('PIN kosong')->assertSee('Lulusan memverifikasi draft')->assertSee('Selesai')
        ->set('belum', 'terima')->assertSee($this->a->nim)->assertDontSee($this->b->nim)
        ->set('belum', 'pin')->assertSee($this->tanpaPin->nim)->assertDontSee($this->a->nim)
        ->set('belum', '')->call('pilihProdi', (string) $this->a->prodi_id)->assertSee($this->a->nim);

    $jur = petugas('admin_jurusan');
    $jur->forceFill(['jurusan_id' => $this->a->prodi->jurusan_id])->save();
    $luar = Lulusan::whereHas('prodi', fn ($q) => $q->where('jurusan_id', '!=', $this->a->prodi->jurusan_id))->firstOrFail();
    Livewire::actingAs($jur)->test(ChecklistGelombang::class)->assertSee($this->a->nim)->assertDontSee($luar->nim);
});
