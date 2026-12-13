<?php

use App\Livewire\Admin\Bantuan;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\PermintaanBantuan;
use App\Models\Prodi;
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
    $this->l = Lulusan::with('prodi')->where('nim', '711430122002')->first();
});

function isianBantuan(array $ubah = []): array
{
    return array_merge([
        'nama' => 'Lulusan Uji', 'nim' => '711430122002', 'kategori' => 'login',
        'pesan' => 'Tidak bisa masuk walau tanggal lahir sudah benar.', 'no_wa' => '0812 3456 7890', 'email' => '',
    ], $ubah);
}

it('menampilkan halaman bantuan publik tanpa masuk', function () {
    $this->get(route('bantuan', ['masalah' => 'login']))->assertOk()
        ->assertSee('Butuh bantuan?')->assertSee('Tidak bisa masuk (login)');
    $this->get(route('lulusan.masuk'))->assertSee(route('bantuan', ['masalah' => 'login']), false);
});

it('menampilkan Bantuan di menu lulusan dan mengisi nama serta NIM otomatis', function () {
    $this->actingAs($this->l, 'lulusan')->get(route('bantuan'))->assertOk()
        ->assertSee('title="Bantuan"', false)
        ->assertSee('value="'.$this->l->nim.'"', false);
});

it('menyimpan permintaan bantuan dan meneruskannya ke jurusan lulusan dari NIM', function () {
    $this->post(route('bantuan.kirim'), isianBantuan())
        ->assertSessionHasNoErrors()->assertRedirect(route('bantuan'))->assertSessionHas('bantuan_terkirim');

    $p = PermintaanBantuan::sole();
    expect($p->kode)->toStartWith('BTN-')
        ->and($p->no_wa)->toBe('6281234567890')
        ->and($p->lulusan_id)->toBe($this->l->id)
        ->and($p->jurusan_id)->toBe($this->l->prodi->jurusan_id)
        ->and($p->status)->toBe('baru');
    $this->followingRedirects()->get(route('bantuan'))->assertOk();
});

it('memakai prodi pilihan bila NIM tidak ditemukan dan mewajibkan kontak', function () {
    $prodi = Prodi::where('jurusan_id', '!=', $this->l->prodi->jurusan_id)->first();

    $this->post(route('bantuan.kirim'), isianBantuan(['no_wa' => '', 'email' => '']))->assertSessionHasErrors(['no_wa', 'email']);
    $this->post(route('bantuan.kirim'), isianBantuan(['nim' => '999999999', 'kategori' => 'nim', 'no_wa' => '', 'email' => 'Contoh@Example.com', 'prodi_id' => $prodi->id]))
        ->assertSessionHasNoErrors();

    $p = PermintaanBantuan::sole();
    expect($p->lulusan_id)->toBeNull()->and($p->jurusan_id)->toBe($prodi->jurusan_id)->and($p->email)->toBe('contoh@example.com');
});

it('mengabaikan kiriman bot yang mengisi kolom jebakan', function () {
    $this->post(route('bantuan.kirim'), isianBantuan(['situs' => 'http://spam.example']))->assertRedirect(route('bantuan'));
    expect(PermintaanBantuan::count())->toBe(0);
});

it('membatasi admin jurusan pada permintaan jurusannya dan mencatat tindak lanjut', function () {
    $this->post(route('bantuan.kirim'), isianBantuan());
    $this->post(route('bantuan.kirim'), isianBantuan(['nim' => '123456789', 'nama' => 'Orang Lain Jurusan']));
    $milik = PermintaanBantuan::whereNotNull('jurusan_id')->sole();
    $lain = PermintaanBantuan::whereNull('jurusan_id')->sole();

    $jurusan = petugas('admin_jurusan');
    $jurusan->forceFill(['jurusan_id' => $this->l->prodi->jurusan_id])->save();

    $this->actingAs($jurusan)->get(route('admin.bantuan'))->assertOk()->assertSee($milik->kode)->assertDontSee($lain->kode);

    Livewire::actingAs($jurusan)->test(Bantuan::class)
        ->call('pilih', $milik->id)
        ->set('statusBaru', 'selesai')->set('tanggapan', '')
        ->call('simpan')->assertHasErrors('tanggapan')
        ->set('tanggapan', 'Tanggal lahir dikoreksi, sudah bisa masuk.')
        ->call('simpan')->assertHasNoErrors();
    expect($milik->fresh()->status)->toBe('selesai')->and($milik->fresh()->ditangani_oleh)->toBe($jurusan->id);

    Livewire::actingAs($jurusan)->test(Bantuan::class)->call('pilih', $lain->id)->assertStatus(404);

    $this->actingAs(petugas('admin_direktorat'))->get(route('admin.bantuan'))->assertSee($lain->kode)->assertDontSee($milik->kode);
});

it('menampilkan tombol WhatsApp Poltekkes mengambang hanya di beranda', function () {
    $this->get(route('beranda'))->assertOk()->assertSee('https://wa.me/6289504252514', false)->assertSee('Hubungi WhatsApp Poltekkes Kemenkes Manado');
    $this->get(route('bantuan'))->assertOk()->assertDontSee('https://wa.me/6289504252514', false);
});

it('mencatat setiap tindak lanjut dan menampilkannya kepada pelapor (masuk atau lewat nomor + NIM)', function () {
    $this->post(route('bantuan.kirim'), isianBantuan());
    $p = PermintaanBantuan::sole();
    $jurusan = petugas('admin_jurusan');
    $jurusan->forceFill(['jurusan_id' => $this->l->prodi->jurusan_id, 'name' => 'Petugas Rahasia Zeta'])->save();

    Livewire::actingAs($jurusan)->test(Bantuan::class)
        ->call('pilih', $p->id)->assertSet('tanggapan', '')
        ->set('statusBaru', 'diproses')->set('tanggapan', 'Silakan melapor ke admin jurusan dengan membawa KTP.')
        ->call('simpan')->assertHasNoErrors()
        ->call('pilih', $p->id)->assertSee('Silakan melapor ke admin jurusan')
        ->call('simpan')->assertHasErrors('tanggapan')      // tanpa catatan & status sama: ditolak
        ->set('statusBaru', 'selesai')->set('tanggapan', 'Kuota draft sudah ditambah, silakan kirim ulang.')
        ->call('simpan')->assertHasNoErrors();

    expect($p->tindakLanjut()->pluck('status')->all())->toBe(['diproses', 'selesai'])
        ->and($p->fresh()->tanggapan)->toBe('Kuota draft sudah ditambah, silakan kirim ulang.');

    // Pelapor yang masuk melihat seluruh riwayat (tanpa nama petugas).
    auth('web')->logout();
    $this->actingAs($this->l, 'lulusan')->get(route('bantuan'))->assertOk()
        ->assertSee('Permintaan bantuan saya')->assertSee($p->kode)
        ->assertSee('Silakan melapor ke admin jurusan dengan membawa KTP.')
        ->assertSee('Kuota draft sudah ditambah, silakan kirim ulang.')
        ->assertDontSee($jurusan->name);
    auth('lulusan')->logout();

    // Tanpa masuk: nomor + NIM harus cocok.
    $this->post(route('bantuan.cek'), ['kode' => strtolower($p->kode), 'nim_cek' => '711490125001'])->assertSessionHasErrors('kode', null, 'cek');
    $this->followingRedirects()->post(route('bantuan.cek'), ['kode' => strtolower($p->kode), 'nim_cek' => $p->nim])
        ->assertOk()->assertSee('Kuota draft sudah ditambah, silakan kirim ulang.');
});
