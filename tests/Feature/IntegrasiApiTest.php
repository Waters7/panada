<?php

use App\Livewire\Admin\DataAlumni;
use App\Livewire\Admin\Integrasi;
use App\Models\GelombangYudisium;
use App\Models\KlienIntegrasi;
use App\Models\Lulusan;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create(['nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20']);
    imporContoh();
    $this->klien = function (array $ubah = []) {
        $k = new KlienIntegrasi([...['nama' => 'Aplikasi Fiktif', 'penanggung_jawab' => 'Tim IT', 'izin' => array_keys(KlienIntegrasi::IZIN)], ...$ubah]);
        $token = $k->tokenBaru();
        $k->save();

        return $token;
    };
});

it('menolak tanpa token, token mati, kedaluwarsa, izin kurang, dan IP lain', function () {
    $this->getJson('/api/v1/prodi')->assertUnauthorized();
    $this->withToken('pnd_salah')->getJson('/api/v1/prodi')->assertUnauthorized();

    $t = ($this->klien)(['izin' => ['prodi.baca']]);
    $this->withToken($t)->getJson('/api/v1/prodi')->assertOk()->assertJsonCount(15, 'data')->assertJsonStructure(['data' => [['kode_prodi', 'kelas', 'jenjang', 'nama', 'jurusan']]]);
    $this->withToken($t)->getJson('/api/v1/lulusan')->assertForbidden();

    $k = KlienIntegrasi::sole();
    $k->update(['alamat_ip' => ['203.0.113.0/24']]);
    $this->withToken($t)->getJson('/api/v1/prodi')->assertForbidden();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->withToken($t)->getJson('/api/v1/prodi')->assertOk();
    $k->update(['alamat_ip' => null, 'kedaluwarsa_at' => today()->subDay()]);
    $this->withToken($t)->getJson('/api/v1/prodi')->assertUnauthorized();
    $k->update(['kedaluwarsa_at' => today(), 'aktif' => false]);
    $this->withToken($t)->getJson('/api/v1/prodi')->assertUnauthorized();

    expect(DB::table('log_integrasi')->pluck('kode_jawaban')->all())->toBe([200, 403, 403, 200]);
});

it('mengirim lulusan per halaman, hanya yang berubah, tanpa data pribadi sensitif', function () {
    $l = Lulusan::whereNotNull('nik_hash')->firstOrFail();
    $l->update(['email' => 'rahasia@example.com', 'no_wa' => '6281234567890']);
    $t = ($this->klien)();

    $nim = [];
    $cursor = null;
    do {
        $r = $this->withToken($t)->getJson('/api/v1/lulusan?per_halaman=5'.($cursor ? "&cursor={$cursor}" : ''))->assertOk()->assertHeader('cache-control');
        $nim = [...$nim, ...array_column($r->json('data'), 'nim')];
        $cursor = $r->json('berikutnya');
    } while ($cursor);
    expect($nim)->toHaveCount(Lulusan::count())->and(array_unique($nim))->toHaveCount(count($nim));

    $isi = $this->withToken($t)->getJson("/api/v1/lulusan/{$l->nim}")->assertOk()->assertJsonPath('data.nim', $l->nim)->assertJsonPath('data.ada_nik', true)->getContent();
    foreach ([$l->nik, $l->tanggal_lahir, $l->tempat_lahir, 'rahasia@example.com', '6281234567890', $l->nik_hash, ...array_filter([$l->pin, $l->pin_hash])] as $rahasia) {
        expect($isi)->not->toContain((string) $rahasia);
    }
    $this->withToken($t)->getJson('/api/v1/lulusan/99999999')->assertNotFound();
    $this->withToken($t)->getJson('/api/v1/lulusan?per_halaman=9999')->assertUnprocessable();

    DB::table('gelombang_yudisium')->update(['updated_at' => '2026-01-01 00:00:00']);
    DB::table('lulusan')->update(['updated_at' => '2026-01-01 00:00:00']);
    DB::table('lulusan')->where('id', $l->id)->update(['updated_at' => '2026-12-17 10:00:00']);
    $sejak = urlencode(Carbon::parse('2026-12-17 09:00:00')->toIso8601String());
    $this->withToken($t)->getJson("/api/v1/lulusan?diubah_sejak={$sejak}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.nim', $l->nim);
    $this->withToken($t)->getJson('/api/v1/gelombang')->assertOk()->assertJsonPath('data.0.tanggal_lulus', '2026-12-07');
});

it('menerima riwayat organisasi dari BRUDEL dan menampilkannya di Data Alumni', function () {
    [$a, $b] = Lulusan::orderBy('id')->take(2)->get()->all();
    $baris = fn (string $org, string $peran) => ['organisasi' => $org, 'peran' => $peran, 'kategori' => 'Unit', 'periode' => '2025/2026', 'mulai' => '2025-09-01', 'selesai' => '2026-08-31', 'lulusan_id' => $b->id];
    $isi = ['data' => [['nim' => $a->nim, 'riwayat' => [$baris('BEM Fiktif', 'Ketua'), $baris('UKM Fiktif', 'Anggota')]], ['nim' => '99999999', 'riwayat' => []]]];

    $baca = ($this->klien)(['izin' => ['lulusan.baca']]);
    $this->withToken($baca)->postJson('/api/v1/riwayat-organisasi', $isi)->assertForbidden();
    $t = ($this->klien)(['nama' => 'BRUDEL', 'izin' => ['organisasi.tulis']]);
    $this->withToken($t)->getJson('/api/v1/lulusan')->assertForbidden();

    foreach ([1, 2] as $_) {   // dikirim ulang tidak menggandakan
        $this->withToken($t)->postJson('/api/v1/riwayat-organisasi', $isi)->assertOk()->assertExactJson(['disimpan' => 1, 'tidak_ditemukan' => ['99999999']]);
    }
    expect($a->riwayatOrganisasi()->count())->toBe(2)->and($b->riwayatOrganisasi()->count())->toBe(0);
    $this->withToken($t)->postJson('/api/v1/riwayat-organisasi', ['data' => [['nim' => $a->nim, 'riwayat' => [['organisasi' => 'X']]]]])->assertUnprocessable();
    expect($a->riwayatOrganisasi()->count())->toBe(2);

    $s = petugas('super_admin');
    Livewire::actingAs($s)->test(DataAlumni::class)->set('tahun', 2026)->assertSee('BEM Fiktif · Ketua');
    $this->actingAs($s)->get(route('admin.lulusan', $a))->assertOk()->assertSee('Riwayat organisasi')->assertSee('periode 2025/2026')->assertSee('1 September 2025');
});

it('membuat token sekali tampil, mengganti, dan mematikannya dari halaman Integrasi', function () {
    $s = petugas('super_admin');
    $h = Livewire::actingAs($s)->test(Integrasi::class)->call('buat')->assertHasErrors(['nama', 'penanggungJawab', 'izin'])
        ->set('nama', 'Portal IT')->set('penanggungJawab', 'Tim IT')->set('izin', ['prodi.baca'])->set('alamatIp', '999.1.1.1')->call('buat')->assertHasErrors('alamatIp')
        ->set('alamatIp', '')->call('buat')->assertHasNoErrors();
    preg_match('/pnd_[A-Za-z0-9]{48}/', $h->html(), $m);
    $k = KlienIntegrasi::sole();
    expect($k->token_hash)->toBe(hash('sha256', $m[0]))->and(json_encode($h->snapshot))->not->toContain($m[0]);
    $h->call('$refresh')->assertDontSee($m[0]);
    $this->withToken($m[0])->getJson('/api/v1/prodi')->assertOk();

    $h->call('gantiToken', $k->id);
    $this->withToken($m[0])->getJson('/api/v1/prodi')->assertUnauthorized();
    $h->call('ubahAktif', $k->id);
    expect($k->fresh()->aktif)->toBeFalse();

    Livewire::actingAs(petugas('admin_direktorat'))->test(Integrasi::class)->assertForbidden();
});

it('mengirim agenda dengan tanggal pasti saja dan satu wisuda per tanggal', function () {
    GelombangYudisium::query()->update(['tanggal_wisuda' => '2026-12-17', 'tanggal_sumpah' => '2026-12-16']);
    $g = GelombangYudisium::first();
    $lain = GelombangYudisium::create(['nama' => 'Yudisium 25 Mei 2026', 'tahun_akademik' => '2025/2026', 'tanggal_lulus' => '2026-05-25', 'tanggal_wisuda' => '2026-12-17']);
    GelombangYudisium::create(['nama' => 'Tahap I', 'tahun_akademik' => '2026/2027', 'tanggal_lulus' => '2027-09-15', 'tanggal_sementara' => true]);

    $this->withToken(($this->klien)(['nama' => 'Tanpa izin agenda', 'izin' => ['lulusan.baca']]))->getJson('/api/v1/agenda')->assertForbidden();
    $data = $this->withToken(($this->klien)(['izin' => ['agenda.baca']]))->getJson('/api/v1/agenda')->assertOk()->json('data');

    expect($data)->toBe([
        ['id' => "yudisium-{$lain->id}", 'jenis' => 'yudisium', 'judul' => 'Yudisium 25 Mei 2026 · TA 2025/2026', 'mulai' => '2026-05-25', 'selesai' => '2026-05-25'],
        ['id' => "yudisium-{$g->id}", 'jenis' => 'yudisium', 'judul' => 'Yudisium Tahap II · TA 2025/2026', 'mulai' => '2026-12-07', 'selesai' => '2026-12-07'],
        ['id' => "sumpah-{$g->id}", 'jenis' => 'sumpah_profesi', 'judul' => 'Sumpah profesi Tahap II · TA 2025/2026', 'mulai' => '2026-12-16', 'selesai' => '2026-12-16'],
        ['id' => 'wisuda-2026-12-17', 'jenis' => 'wisuda', 'judul' => 'Wisuda Poltekkes Kemenkes Manado', 'mulai' => '2026-12-17', 'selesai' => '2026-12-17'],
    ]);
});
