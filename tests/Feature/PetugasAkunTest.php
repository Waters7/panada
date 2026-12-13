<?php

use App\Livewire\Admin\Pengguna;
use App\Models\Jurusan;
use App\Models\User;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([MasterSeeder::class, PeranSeeder::class]));

function petugasNip(string $nip = '199001012020011001', array $peran = ['admin_direktorat']): User
{
    $u = User::create(['name' => 'Andika Fiktif', 'nip' => $nip, 'password' => $nip, 'wajib_ganti_sandi' => true]);
    $u->forceFill(['email_verified_at' => now()])->save();
    $u->syncRoles($peran);

    return $u;
}

it('masuk dengan NIP lalu wajib mengganti kata sandi awal', function () {
    config(['panada.wajib_2fa' => false]);
    $u = petugasNip();

    $this->post(route('login.store'), ['login' => '1990 0101 2020 01 1 001', 'password' => $u->nip])->assertRedirect();
    $this->assertAuthenticatedAs($u);
    $this->get(route('admin.dasbor'))->assertRedirect(route('petugas.ganti-sandi'));
    $this->get(route('buku.rak'))->assertRedirect(route('petugas.ganti-sandi'));
    $this->get(route('petugas.ganti-sandi'))->assertOk()->assertSee('Ganti kata sandi awal');

    $this->post(route('petugas.ganti-sandi.simpan'), ['password' => $u->nip, 'password_confirmation' => $u->nip])
        ->assertSessionHasErrors('password');
    $this->post(route('petugas.ganti-sandi.simpan'), ['password' => 'SandiBaru#2026', 'password_confirmation' => 'SandiBaru#2026'])
        ->assertRedirect(route('admin.dasbor'));

    expect($u->fresh()->wajib_ganti_sandi)->toBeFalse();
    $this->get(route('admin.dasbor'))->assertOk();
});

it('menolak NIP dengan kata sandi salah', function () {
    petugasNip();
    $this->post(route('login.store'), ['login' => '199001012020011001', 'password' => 'salah'])->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('menggabungkan hak akses dari beberapa peran', function () {
    config(['panada.wajib_2fa' => false]);
    $u = petugasNip(peran: ['admin_tracer', 'admin_jurusan']);
    $u->update(['jurusan_id' => Jurusan::where('nama', 'Gizi')->value('id'), 'wajib_ganti_sandi' => false]);
    $this->actingAs($u);

    $this->get(route('admin.tracer'))->assertOk();
    $this->get(route('admin.status'))->assertOk();
    $this->get(route('admin.dasbor'))->assertOk();
    $this->get(route('admin.cetak.uji'))->assertForbidden();
    expect($u->terbatasJurusan())->toBeTrue();
});

it('super admin membuat akun ber-NIP dengan peran ganda dan sandi awal NIP', function () {
    config(['panada.wajib_2fa' => false]);
    $s = petugasNip('199001012020011009', ['super_admin']);
    $s->update(['wajib_ganti_sandi' => false]);
    $this->actingAs($s);

    Livewire::test(Pengguna::class)
        ->set('f.name', 'Bunga Contoh')->set('f.nip', '199102022021012002')
        ->set('f.peran', ['admin_direktorat', 'admin_jurusan'])
        ->call('simpan')->assertHasErrors('f.jurusan_id')
        ->set('f.jurusan_id', Jurusan::where('nama', 'Gizi')->value('id'))->call('simpan')->assertHasNoErrors();

    $b = User::where('nip', '199102022021012002')->first();
    expect($b->getRoleNames()->sort()->values()->all())->toBe(['admin_direktorat', 'admin_jurusan'])
        ->and($b->wajib_ganti_sandi)->toBeTrue()
        ->and(Hash::check('199102022021012002', $b->password))->toBeTrue()
        ->and($b->email)->toBeNull();

    Livewire::test(Pengguna::class)->call('ubah', $s->id)->set('f.peran', ['admin_direktorat'])->call('simpan')->assertHasErrors('f.peran');
});

it('seeder petugas mengambil NIP dari daftar pegawai dan tidak menimpa sandi', function () {
    $seeder = new PetugasSeeder;
    $seeder->daftar = [
        '/^Andika Fiktif/i' => [['super_admin'], null],
        '/^Bunga Contoh Rarung/i' => [['admin_jurusan'], 'Gizi'],   // 2 cocok → dilewati
        '/^Citra Uji/i' => [['admin_tracer'], null],                // NIP tidak valid → tidak ada
    ];
    $seeder->run(base_path('tests/fixtures/pegawai_fiktif.xlsx'));

    expect(User::count())->toBe(1);
    $a = User::first();
    expect($a->nip)->toBe('199001012020011001')->and($a->name)->toStartWith('Dr. Andika')
        ->and($a->hasRole('super_admin'))->toBeTrue()->and($a->wajib_ganti_sandi)->toBeTrue();

    $a->forceFill(['password' => 'SudahDiganti#1', 'wajib_ganti_sandi' => false])->save();
    $seeder->run(base_path('tests/fixtures/pegawai_fiktif.xlsx'));
    expect(Hash::check('SudahDiganti#1', $a->fresh()->password))->toBeTrue()->and(User::count())->toBe(1);
});

it('membuka dan menyimpan profil akun NIP tanpa email', function () {
    config(['panada.wajib_2fa' => false]);
    $u = petugasNip();
    $u->update(['wajib_ganti_sandi' => false]);
    $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()]);

    $this->get(route('profile.edit'))->assertOk()->assertSee('NIP (untuk masuk)');
    Livewire::test('pages::settings.profile')->set('name', 'Andika Baru')->set('email', '')->call('updateProfileInformation')->assertHasNoErrors();
    expect($u->fresh()->name)->toBe('Andika Fiktif')->and($u->fresh()->email)->toBeNull();
});

it('pesan aturan kata sandi tampil dalam bahasa Indonesia', function () {
    app()->setLocale('id');
    $v = Validator::make(['password' => 'abcdefgh'], ['password' => [Password::min(8)->mixedCase()]]);
    expect($v->errors()->first('password'))->toBe('Kata sandi harus mengandung huruf besar dan huruf kecil.');
});

it('petugas mengonfirmasi kata sandi lalu mengganti kata sandinya sendiri', function () {
    $u = petugas('admin_jurusan', 'Gizi');
    $u->update(['password' => Hash::make('Lama12345'), 'wajib_ganti_sandi' => false]);
    $this->actingAs($u, 'web');

    // Konfirmasi kata sandi Fortify tetap berfungsi (dulu galat 500: kolom "login").
    $this->post(route('password.confirm.store'), ['password' => 'salah'])->assertSessionHasErrors();
    $this->post(route('password.confirm.store'), ['password' => 'Lama12345'])->assertSessionHasNoErrors();
    $this->get(route('security.edit'))->assertOk()->assertSee('Ganti kata sandi');

    Livewire::test('pages::settings.security')
        ->set('current_password', 'Lama12345')->set('password', 'Baru2026x')->set('password_confirmation', 'Baru2026x')
        ->call('updatePassword')->assertHasNoErrors();
    expect(Hash::check('Baru2026x', $u->fresh()->password))->toBeTrue();
});

it('nama petugas ber-NIP mengikuti DUK dan tidak bisa diubah sendiri', function () {
    $u = petugas('admin_jurusan', 'Gizi');
    $u->update(['nip' => '199001012020121001', 'name' => 'Nama Dari DUK', 'wajib_ganti_sandi' => false]);
    $this->actingAs($u, 'web');

    $this->get(route('profile.edit'))->assertOk()->assertSee('Nama Dari DUK')->assertSee('Nama (dari DUK)');
    Livewire::test('pages::settings.profile')->set('name', 'Nama Lain')->set('email', 'baru@contoh.test')
        ->call('updateProfileInformation')->assertHasNoErrors();
    expect($u->fresh())->name->toBe('Nama Dari DUK')->email->toBe('baru@contoh.test');
});

it('menerima masuk petugas dengan NIP atau email (huruf besar/spasi diabaikan)', function () {
    $u = petugas('admin_jurusan', 'Gizi');
    $u->forceFill(['email' => 'mayang.uji@example.com', 'password' => Hash::make('rahasia-uji-123'), 'wajib_ganti_sandi' => false])->save();

    $this->get(route('login'))->assertOk()->assertSee('NIP atau email')->assertDontSee('inputmode="numeric"', false);
    $this->post(route('login.store'), ['login' => '  Mayang.Uji@Example.com ', 'password' => 'rahasia-uji-123'])->assertRedirect();
    $this->assertAuthenticatedAs($u);
});
