<?php

use App\Livewire\Admin\PengaturanNotifikasi;
use App\Models\Pengaturan;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([MasterSeeder::class, PeranSeeder::class]));

it('hanya super admin yang membuka pengaturan notifikasi', function () {
    $this->actingAs(petugas('admin_direktorat'), 'web')->get(route('admin.notifikasi'))->assertForbidden();
    $this->actingAs(petugas('super_admin'), 'web')->get(route('admin.notifikasi'))->assertOk()
        ->assertSee('Pengaturan Notifikasi')->assertSee('myaccount.google.com/apppasswords')->assertSee('api.fonnte.com/send');
});

it('menyimpan SMTP & token WA terenkripsi lalu menerapkannya ke config', function () {
    $this->actingAs(petugas('super_admin'), 'web');

    Livewire::test(PengaturanNotifikasi::class)
        ->set('f.mail_host', 'http://smtp.gmail.com')->call('simpan')->assertHasErrors('f.mail_host')
        ->set('f.mail_host', 'smtp.gmail.com')->set('f.mail_port', '465')->set('f.mail_enkripsi', 'ssl')
        ->set('f.mail_username', 'akademik@contoh.ac.id')->set('mailPassword', 'sandi-rahasia-16')
        ->set('f.mail_from_address', 'akademik@contoh.ac.id')
        ->set('f.wa_gateway', 'https://api.fonnte.com/send')->set('waToken', 'token-rahasia-wa')
        ->call('simpan')->assertHasNoErrors()
        ->assertSet('mailPassword', '')->assertSet('waToken', '')
        ->assertDontSee('sandi-rahasia-16')->assertDontSee('token-rahasia-wa');

    // Rahasia tersimpan terenkripsi, bukan teks biasa.
    $mentah = DB::table('pengaturan')->whereIn('kunci', ['mail_password', 'wa_token'])->pluck('nilai')->implode(' ');
    expect($mentah)->not->toContain('sandi-rahasia-16')->not->toContain('token-rahasia-wa')
        ->and(Pengaturan::ambil('mail_password'))->toBe('sandi-rahasia-16');

    expect(config('mail.default'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.host'))->toBe('smtp.gmail.com')
        ->and(config('mail.mailers.smtp.port'))->toBe(465)
        ->and(config('mail.mailers.smtp.scheme'))->toBe('smtps')
        ->and(config('mail.mailers.smtp.password'))->toBe('sandi-rahasia-16')
        ->and(config('panada.wa.token'))->toBe('token-rahasia-wa');

    // Simpan ulang dengan kolom sandi kosong: sandi lama tetap.
    Livewire::test(PengaturanNotifikasi::class)->set('f.mail_port', '587')->set('f.mail_enkripsi', 'tls')->call('simpan')->assertHasNoErrors();
    expect(Pengaturan::ambil('mail_password'))->toBe('sandi-rahasia-16');

    // Centang hapus: dikosongkan.
    Livewire::test(PengaturanNotifikasi::class)->set('hapusWaToken', true)->call('simpan');
    expect(Pengaturan::ambil('wa_token'))->toBeNull();
});

it('mengirim email dan WA uji', function () {
    $this->actingAs(petugas('super_admin'), 'web');
    Mail::fake();
    Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);

    Livewire::test(PengaturanNotifikasi::class)
        ->call('kirimEmailUji')->assertHasErrors('ujiEmail')     // SMTP belum diisi / email kosong
        ->set('f.mail_host', 'smtp.contoh.ac.id')->set('f.wa_gateway', 'https://api.fonnte.com/send')->set('waToken', 'tok')
        ->call('simpan')
        ->set('ujiEmail', 'uji@contoh.ac.id')->call('kirimEmailUji')->assertHasNoErrors()
        ->set('ujiWa', '0812')->call('kirimWaUji')->assertHasErrors('ujiWa')
        ->set('ujiWa', '081234567890')->call('kirimWaUji')->assertHasNoErrors();

    Http::assertSent(fn ($r) => $r->url() === 'https://api.fonnte.com/send' && $r->hasHeader('Authorization', 'tok') && $r['target'] === '6281234567890');
});
