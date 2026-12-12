<?php

use App\Enums\TahapIjazah;
use App\Jobs\KirimNotifikasi;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Services\WaGateway;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create(['nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20']);
    imporContoh();
});

it('mengirim email dan WA lewat gateway lalu mencatat di riwayat', function () {
    config(['panada.wa.gateway' => 'https://gateway.test/send', 'panada.wa.token' => 'tkn']);
    Http::fake(['gateway.test/*' => Http::response(['status' => true])]);
    $l = Lulusan::first();
    $l->forceFill(['email' => 'lulusan@contoh.ac.id', 'no_wa' => '0812 3456 7890'])->save();

    (new KirimNotifikasi($l->id, 'Ijazah siap diambil', 'Silakan ambil.'))->handle(app(WaGateway::class));

    Http::assertSent(fn ($r) => $r['target'] === '6281234567890' && $r->hasHeader('Authorization', 'tkn') && str_contains($r['message'], 'Ijazah siap diambil'));
    expect($l->riwayat()->where('kejadian', 'Notifikasi dikirim')->first()?->data['kanal'])->toBe('email & WA');
});

it('mengantrekan notifikasi saat ijazah siap diambil', function () {
    Queue::fake();
    $l = Lulusan::first();
    $l->forceFill(['tahap' => TahapIjazah::ProsesTtdDirektur])->save();
    $l->pindahTahap(TahapIjazah::SiapDiambil, ['tipe' => 'sistem', 'nama' => 'Uji']);

    Queue::assertPushed(KirimNotifikasi::class, fn ($j) => $j->lulusanId === $l->id && $j->judul === 'Ijazah siap diambil');
});
