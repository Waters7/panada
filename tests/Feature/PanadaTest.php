<?php

use App\Enums\TahapIjazah;
use App\Livewire\Admin\LulusanDetail;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Services\YudisiumImporter;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    $this->gelombang = GelombangYudisium::create([
        'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI',
        'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20',
    ]);
});

it('mengimpor template yudisium: menolak dan menandai baris bermasalah, tidak diam-diam', function () {
    $lap = imporContoh();

    expect($lap->jumlah_baris)->toBe(41)
        ->and($lap->jumlah_masuk)->toBe(39)
        ->and($lap->jumlah_ditolak)->toBe(2)
        ->and($lap->jumlah_ditandai)->toBe(4);

    expect(Lulusan::where('nim', '714840123906')->exists())->toBeFalse();   // PIN salah prefiks → ditolak
    $anomali = Lulusan::where('nim', '711430122908')->first();               // TTL angka serial Excel
    expect($anomali->tanggal_lahir)->toBe('2005-11-13');
    expect($anomali->riwayat()->exists())->toBeTrue();
});

it('menolak seluruh berkas Gelombang 1 yang kolomnya bergeser', function () {
    $lap = app(YudisiumImporter::class)->impor(
        base_path('tests/fixtures/ijazah_gel1_bergeser.xlsx'), 'bergeser.xlsx', $this->gelombang, petugas('admin_direktorat')
    );

    expect($lap->galat_berkas)->not->toBeEmpty();
    expect(Lulusan::count())->toBe(0);
});

it('mengarahkan tamu ke halaman masuk yang sesuai', function () {
    $this->get('/admin')->assertRedirect(route('login'));
    $this->get('/lulusan/draft')->assertRedirect(route('lulusan.masuk'));
});

it('mewajibkan 2FA untuk petugas', function () {
    $u = petugas('super_admin');
    $u->forceFill(['two_factor_confirmed_at' => null])->save();

    $this->actingAs($u)->get('/admin')->assertRedirect(route('security.edit'));
});

it('membatasi admin jurusan hanya pada lulusan jurusannya', function () {
    imporContoh();
    $kep = petugas('admin_jurusan', 'Keperawatan');
    $gizi = Lulusan::whereHas('prodi.jurusan', fn ($q) => $q->where('nama', 'Gizi'))->first();
    $perawat = Lulusan::whereHas('prodi.jurusan', fn ($q) => $q->where('nama', 'Keperawatan'))->first();

    $this->actingAs($kep)->get(route('admin.lulusan', $gizi))->assertForbidden();
    $this->actingAs($kep)->get(route('admin.lulusan', $perawat))->assertOk();
    $this->actingAs($kep)->get(route('admin.pengguna'))->assertForbidden();
    $this->actingAs($kep)->post(route('admin.cetak.prodi'))->assertForbidden();
});

it('cek status publik tidak membocorkan data pribadi', function () {
    imporContoh();
    $l = Lulusan::where('nim', '711430122002')->first();

    $this->get(route('cek-status', ['nim' => $l->nim]))
        ->assertOk()
        ->assertDontSee($l->nama)
        ->assertDontSee($l->tempat_lahir);
});

it('menjalankan alur lulusan: masuk, buka draft, kirim verifikasi', function () {
    Storage::fake('local');
    imporContoh();
    $l = Lulusan::where('nim', '711430122002')->first();

    $this->post(route('lulusan.masuk.kirim'), ['nim' => $l->nim, 'tanggal_lahir' => '1999-01-01'])
        ->assertSessionHasErrors();
    $this->post(route('lulusan.masuk.kirim'), ['nim' => $l->nim, 'tanggal_lahir' => $l->tanggal_lahir])
        ->assertRedirect(route('lulusan.draft'));

    $this->post(route('lulusan.buka'), ['siap' => '1'])->assertRedirect(route('lulusan.draft'));
    $this->post(route('lulusan.buka'), ['siap' => '1']);                 // segarkan: token sama
    expect($l->fresh()->tampilanDraft()->count())->toBe(1);

    $gambar = $this->get(route('lulusan.draft.gambar'));
    $gambar->assertOk();
    expect($gambar->headers->get('content-type'))->toContain('image/png');

    $png = 'data:image/png;base64,'.base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    $this->post(route('lulusan.kirim'), [
        'pernyataan' => '1',
        'email' => 'lulusan.uji@example.com', 'email_confirmation' => 'lulusan.uji@example.com',
        'no_wa' => '0822 7110 4853',
        'foto' => UploadedFile::fake()->image('foto.jpg', 600, 800),
        'nama_ok' => '1', 'nim_ok' => '1', 'ttl_ok' => '0', 'ttl_benar' => 'Langowan, 23 Juli 2002',
        'bukti_ttl' => UploadedFile::fake()->image('ktp.jpg', 400, 300),
        'ttd_nama' => $png, 'ttd_nim' => $png, 'ttd_ttl' => $png,
    ])->assertSessionHasNoErrors()->assertRedirect(route('lulusan.draft'));

    $l->refresh();
    expect($l->tahap)->toBe(TahapIjazah::DikirimLulusan);
    expect($l->verifikasiTerakhir->kode_verifikasi)->toStartWith('PND-');

    $this->get(route('lulusan.lembar'))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('lulusan.draft'))->assertSee('Wajib: cetak lembar ini dan serahkan ke admin Jurusan');

    // Admin jurusan lain tidak bisa membuka; admin jurusan sendiri wajib menerima lembar cetak dulu.
    $lain = petugas('admin_jurusan', 'Farmasi');
    $this->actingAs($lain, 'web')->get(route('admin.lulusan', $l))->assertForbidden();

    $admin = petugas('admin_jurusan', $l->prodi->jurusan->nama);
    $this->actingAs($admin, 'web');
    Livewire\Livewire::test(LulusanDetail::class, ['lulusan' => $l])
        ->assertSee('Lembar verifikasi cetak belum diterima')
        ->call('setujui')->assertHasErrors('catatanKeputusan')
        ->call('terimaLembar')
        ->call('setujui')->assertHasNoErrors();

    expect($l->fresh()->tahap)->toBe(TahapIjazah::DisetujuiJurusan)
        ->and($l->verifikasiTerakhir->fresh()->lembar_diterima_oleh)->toBe($admin->id)
        ->and($l->riwayat()->where('kejadian', 'Lembar verifikasi cetak diterima jurusan')->exists())->toBeTrue();
});

it('mengunci draft setelah kuota habis', function () {
    imporContoh();
    $l = Lulusan::where('nim', '711430122002')->first();
    $l->update(['kuota_draft' => 0]);

    $this->post(route('lulusan.masuk.kirim'), ['nim' => $l->nim, 'tanggal_lahir' => $l->tanggal_lahir]);
    $this->post(route('lulusan.buka'), ['siap' => '1'])->assertForbidden();
});

it('menampilkan menu samping lulusan dengan progres dan pintasan', function () {
    imporContoh();
    $l = Lulusan::where('nim', '711430122002')->first();
    $this->actingAs($l, 'lulusan');

    $this->get(route('lulusan.draft'))->assertOk()
        ->assertSee('Menu lulusan')->assertSee('Progres ijazah')->assertSee('Draft ijazah')
        ->assertSee('Status ijazah')->assertSee('Buku alumni')
        ->assertDontSee('Tracer study</span>', false);   // belum kirim: belum ada pintasan tracer

    $l->forceFill(['tahap' => TahapIjazah::DisetujuiJurusan])->save();
    $this->get(route('lulusan.draft'))->assertSee('Ringkasan ijazah')->assertSee('Riwayat proses')->assertSee('data-bagian="tracer"', false);
    $this->get(route('cek-status', ['nim' => '711430122901']))->assertDontSee('Menu lulusan');
});
