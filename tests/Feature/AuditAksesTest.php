<?php

use App\Livewire\Admin\HakAkses;
use App\Livewire\Admin\LulusanDetail;
use App\Livewire\Admin\Pengguna;
use App\Models\GelombangYudisium;
use App\Models\Jurusan;
use App\Models\Lulusan;
use App\Models\User;
use App\Support\HakAkses as HakAksesKatalog;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/*
 * Audit hak akses (CLAUDE.md aturan 6). Matriks ini juga didokumentasikan di docs/PANDUAN-ADMIN.md.
 * s = super_admin, d = admin_direktorat, j = admin_jurusan, t = admin_tracer, p = pimpinan.
 */
const MATRIKS = [
    'admin.dasbor' => 'sdjp',
    'admin.status' => 'sdjp',
    'admin.checklist' => 'sdjp',
    'admin.master' => 'sdjp',
    'admin.tahun-data' => 'sdjp',
    'admin.verifikasi' => 'sdj',
    'admin.impor' => 'sd',
    'admin.impor.template' => 'sdj',
    'admin.calon' => 'sdj',
    'admin.cetak.uji' => 'sd',
    'admin.cetak-ijazah' => 'sd',
    'admin.tanda-terima' => 'sd',
    'admin.perbaikan' => 'sd',
    'admin.sumpah' => 'sd',
    'admin.tracer' => 'sdt',
    'admin.survei' => 'sdjtp',
    'admin.survei.qr' => 'sdjtp',
    'admin.pengguna' => 's',
    'admin.integrasi' => 's',
];

const PERAN = ['s' => 'super_admin', 'd' => 'admin_direktorat', 'j' => 'admin_jurusan', 't' => 'admin_tracer', 'p' => 'pimpinan'];

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create(['nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20']);
});

it('memberi akses menu petugas sesuai matriks peran', function (string $kode) {
    $u = petugas(PERAN[$kode], $kode === 'j' ? 'Keperawatan' : null);
    $this->actingAs($u);

    foreach (MATRIKS as $rute => $boleh) {
        $r = $this->get(route($rute));
        $status = $r->getStatusCode();
        if (str_contains($boleh, $kode)) {
            expect($status)->toBe(200, PERAN[$kode]." seharusnya bisa membuka {$rute}");
        } elseif ($rute === 'admin.dasbor') {
            $r->assertRedirect(route('admin.tracer'));
        } else {
            expect($status)->toBe(403, PERAN[$kode]." seharusnya ditolak di {$rute} (dapat {$status})");
        }
    }
})->with(array_keys(PERAN));

it('menolak tamu dan lulusan di semua menu petugas', function () {
    foreach (array_keys(MATRIKS) as $rute) {
        $this->get(route($rute))->assertRedirect(route('login'));
    }
    imporContoh();
    $this->actingAs(Lulusan::first(), 'lulusan');
    foreach (array_keys(MATRIKS) as $rute) {
        expect($this->get(route($rute))->getStatusCode())->toBeIn([302, 403]);
    }
});

it('memastikan setiap rute admin dilindungi auth, 2FA, peran petugas, dan hak akses', function () {
    $tanpa = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.'))
        ->reject(function ($r) {
            $mw = $r->gatherMiddleware();

            return in_array('auth', $mw, true) && in_array('wajib2fa', $mw, true)
                && in_array('petugas', $mw, true)
                // Selain dasbor & cari cepat (dibatasi di dalam), setiap rute wajib punya hak akses.
                && (in_array($r->getName(), ['admin.dasbor', 'admin.cari'], true) || collect($mw)->contains(fn ($m) => str_starts_with((string) $m, 'permission:')));
        })
        ->map(fn ($r) => $r->getName())->values()->all();

    expect($tanpa)->toBe([]);
});

it('menampilkan menu samping sesuai peran dan cari cepat dibatasi jurusan', function () {
    imporContoh();
    $tracer = petugas('admin_tracer');
    $this->actingAs($tracer)->get(route('admin.tracer'))->assertOk()
        ->assertSee('Tracer Study')->assertSee('Buku Alumni')->assertDontSee('Verifikasi Draft')->assertDontSee('Impor Yudisium');
    $this->getJson(route('admin.cari', ['q' => '711']))->assertOk()->assertExactJson([]);

    $l = Lulusan::with('prodi.jurusan')->first();
    $jur = petugas('admin_jurusan', $l->prodi->jurusan->nama);
    $this->actingAs($jur)->getJson(route('admin.cari', ['q' => $l->nim]))->assertOk()->assertJsonFragment(['judul' => $l->nama]);

    $lain = petugas('admin_jurusan', $l->prodi->jurusan->nama === 'Farmasi' ? 'Gizi' : 'Farmasi');
    $this->actingAs($lain)->getJson(route('admin.cari', ['q' => $l->nim]))->assertOk()->assertExactJson([]);
});

it('mengatur hak akses peran dari menu Hak Akses dan langsung berlaku', function () {
    $admin = petugas('super_admin');
    $jur = petugas('admin_jurusan', 'Keperawatan');
    $this->actingAs($jur)->get(route('admin.hak-akses'))->assertForbidden();
    $this->actingAs($jur)->get(route('admin.cetak-draft'))->assertForbidden();

    $idJur = Role::findByName('admin_jurusan', 'web')->id;
    Livewire::actingAs($admin)->test(HakAkses::class)
        ->assertSee('Tambah kuota tampil draft')
        ->assertSet("matriks.{$idJur}.kuota__tambah", true)
        ->set("matriks.{$idJur}.ijazah__cetak", true)
        ->set("matriks.{$idJur}.calon__input", false)
        ->call('simpan')->assertSee('Hak akses disimpan untuk: Admin Jurusan');

    $jur = $jur->fresh();
    $this->actingAs($jur)->get(route('admin.cetak-draft'))->assertOk();
    $this->actingAs($jur)->get(route('admin.calon'))->assertForbidden();
    expect(Activity::where('description', 'Hak akses peran diubah')->exists())->toBeTrue();
});

it('membuat peran baru, menetapkannya ke akun, dan menolak menghapus peran yang dipakai', function () {
    $admin = petugas('super_admin');
    $komp = Livewire::actingAs($admin)->test(HakAkses::class)
        ->set('peranBaru', 'Operator Prodi')->set('salinDari', 'pimpinan')->call('tambahPeran')->assertHasNoErrors()
        ->set('peranBaru', 'operator prodi')->call('tambahPeran')->assertHasErrors('peranBaru');

    $r = Role::findByName('Operator Prodi', 'web');
    expect($r->permissions->pluck('name')->sort()->values()->all())
        ->toBe(collect(HakAksesKatalog::BAWAAN['pimpinan'])->sort()->values()->all());

    // Peran buatan bisa dipilih di menu Pengguna; tanpa "Semua jurusan" akun wajib punya jurusan.
    $r->revokePermissionTo('jurusan.semua');
    Livewire::actingAs($admin)->test(Pengguna::class)
        ->assertSee('Operator Prodi')
        ->set('f.name', 'Operator Uji')->set('f.nip', '198001012005011001')->set('f.peran', ['Operator Prodi'])
        ->call('simpan')->assertHasErrors('f.jurusan_id')
        ->set('f.jurusan_id', Jurusan::where('nama', 'Keperawatan')->value('id'))
        ->call('simpan')->assertHasNoErrors();
    $op = User::where('nip', '198001012005011001')->first();
    $op->forceFill(['two_factor_confirmed_at' => now(), 'wajib_ganti_sandi' => false])->save();
    expect($op->hasRole('Operator Prodi'))->toBeTrue()->and($op->terbatasJurusan())->toBeTrue();
    $this->actingAs($op)->get(route('admin.status'))->assertOk();
    $this->actingAs($op)->get(route('admin.verifikasi'))->assertForbidden();

    $this->actingAs($admin);
    $komp->call('hapusPeran', 'Operator Prodi')->assertSee('masih dipakai 1 akun');
    $komp->call('hapusPeran', 'pimpinan')->assertSee('Peran bawaan tidak bisa dihapus');
    $op->syncRoles([]);
    $komp->call('hapusPeran', 'Operator Prodi')->assertSee('dihapus');
    expect(Role::where('name', 'Operator Prodi')->exists())->toBeFalse();
});

it('mengizinkan admin jurusan menambah kuota tampil draft dengan alasan tercatat', function () {
    imporContoh();
    $l = Lulusan::with('prodi.jurusan')->first();
    $jur = petugas('admin_jurusan', $l->prodi->jurusan->nama);
    $awal = $l->kuota_draft;

    Livewire::actingAs($jur)->test(LulusanDetail::class, ['lulusan' => $l])
        ->assertSee('Tambah kuota +1')
        ->call('tambahKuota')->assertHasErrors('alasanKuota')
        ->set('alasanKuota', 'Kuota habis karena sinyal putus saat unggah foto')
        ->call('tambahKuota')->assertHasNoErrors();

    expect($l->fresh()->kuota_draft)->toBe($awal + 1)
        ->and($l->resetKuota()->where('status', 'disetujui')->where('disetujui_oleh', $jur->id)->exists())->toBeTrue();

    // Hak dicabut dari peran → tombol hilang dan aksi ditolak.
    Role::findByName('admin_jurusan', 'web')->revokePermissionTo('kuota.tambah');
    Livewire::actingAs($jur->fresh())->test(LulusanDetail::class, ['lulusan' => $l])
        ->assertDontSee('Tambah kuota +1')->assertSee('Ajukan reset ke akademik')
        ->set('alasanKuota', 'Coba lagi')->call('tambahKuota')->assertForbidden();
});
