<?php

use App\Enums\TahapIjazah;
use App\Livewire\Admin\CalonWisudawan as Halaman;
use App\Models\CalonWisudawan;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Services\CalonWisudawanService;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    $this->jur = petugas('admin_jurusan', 'Keperawatan');
    $this->dir = petugas('admin_direktorat');
    $this->prodi = Prodi::where('kode_prodi', '14301')->firstOrFail();
    $this->gel = GelombangYudisium::create(['nama' => 'Calon Maret 2027', 'tahun_akademik' => '2026/2027', 'tanggal_lulus' => '2027-03-15']);
    $this->isian = fn (array $ubah = []) => [...['prodi_id' => (string) $this->prodi->id, 'nim' => '711430126901', 'nama' => 'Calon  Fiktif', 'tempat_lahir' => 'Manado',
        'tanggal_lahir' => '2004-01-13', 'jk' => 'P', 'agama' => 'Kristen', 'ipk' => '3,75', 'predikat' => 'Pujian', 'nik' => '7171015301040001',
        'email' => 'calon@example.com', 'no_wa' => '081234567890', 'judul_tugas_akhir' => ''], ...$ubah];
});

it('mengalir dari isian jurusan, pengembalian, sampai disetujui direktorat menjadi lulusan', function () {
    Livewire::actingAs($this->jur)->test(Halaman::class)->assertSet('status', 'draf')
        ->call('tambah')->set('form', ($this->isian)())->call('simpan')->assertHasNoErrors()->assertSee('Calon Fiktif');
    $c = CalonWisudawan::sole();
    expect($c->status)->toBe('draf')->and($c->nama)->toBe('Calon Fiktif')->and($c->ipk)->toBe('3.75')->and($c->no_wa)->toBe('6281234567890')
        ->and($c->periksa())->toBe([])->and(Lulusan::count())->toBe(0);
    $mentah = DB::table('calon_wisudawan')->first();
    expect($mentah->nik)->not->toContain('7171015301040001')->and($mentah->tanggal_lahir)->not->toContain('2004');

    // Draf belum bisa disetujui walau id-nya dikirim langsung.
    Livewire::actingAs($this->dir)->test(Halaman::class)->set('pilih', [$c->id])->call('setujui');
    expect(Lulusan::count())->toBe(0);

    Livewire::actingAs($this->jur)->test(Halaman::class)->set('pilih', [$c->id])->call('ajukan')->assertSee('1 calon diajukan');
    expect($c->fresh()->status)->toBe('diajukan');
    Livewire::actingAs($this->jur)->test(Halaman::class)->call('ubah', $c->id)->assertForbidden();
    Livewire::actingAs($this->jur)->test(Halaman::class)->call('hapus', $c->id)->assertForbidden();

    Livewire::actingAs($this->dir)->test(Halaman::class)->assertSet('status', 'diajukan')->assertSee('Calon Fiktif')
        ->set('pilih', [$c->id])->call('kembalikan')->assertHasErrors('catatan')
        ->set('catatan', 'Nama tidak sesuai KTP')->call('kembalikan')->assertHasNoErrors();
    Livewire::actingAs($this->jur)->test(Halaman::class)->call('lihat', 'dikembalikan')->assertSee('Nama tidak sesuai KTP')
        ->call('ubah', $c->id)->set('form.nama', 'Calon Fiktif Benar')->call('simpan')->assertHasNoErrors()
        ->set('pilih', [$c->id])->call('ajukan');

    Livewire::actingAs($this->dir)->test(Halaman::class)->assertSet('gelombangId', $this->gel->id)
        ->set('pilih', [$c->id])->call('setujui')->assertHasNoErrors()->assertSee('1 calon disetujui');
    $l = Lulusan::sole();
    expect($l->nama)->toBe('Calon Fiktif Benar')->and($l->gelombang_id)->toBe($this->gel->id)->and($l->tahap)->toBe(TahapIjazah::Diimpor)
        ->and($l->nik)->toBe('7171015301040001')->and($l->tanggalLahir()->format('Y-m-d'))->toBe('2004-01-13')->and($l->kuota_draft)->toBe(2)
        ->and($l->riwayat()->where('kejadian', 'Disetujui dari calon wisudawan')->exists())->toBeTrue()
        ->and($c->fresh()->status)->toBe('disetujui')->and($c->fresh()->lulusan_id)->toBe($l->id);

    // Ditekan dua kali: tidak membuat lulusan ganda.
    app(CalonWisudawanService::class)->setujui([$c->id], $this->gel, $this->dir);
    expect(Lulusan::count())->toBe(1);
});

it('menjaga batas jurusan dan hak validasi', function () {
    $lain = CalonWisudawan::create([...($this->isian)(['nim' => '711331126903', 'nama' => 'Calon Gizi', 'ipk' => 3.5]), 'prodi_id' => Prodi::where('kode_prodi', '13311')->value('id')]);

    Livewire::actingAs($this->jur)->test(Halaman::class)->assertDontSee('Calon Gizi')->set('pilih', [$lain->id])->call('ajukan');
    expect($lain->fresh()->status)->toBe('draf');
    Livewire::actingAs($this->jur)->test(Halaman::class)->call('tambah')
        ->set('form', ($this->isian)(['prodi_id' => (string) $lain->prodi_id]))->call('simpan')->assertHasErrors('form.prodi_id')
        ->set('form', ($this->isian)(['nim' => '711331126903']))->call('simpan')->assertHasErrors('form.nim');
    Livewire::actingAs($this->jur)->test(Halaman::class)->call('setujui')->assertForbidden();
    Livewire::actingAs($this->jur)->test(Halaman::class)->call('kembalikan')->assertForbidden();
});

it('mengunggah template calon menjadi draf dan melaporkan baris yang ditolak', function () {
    $res = $this->actingAs($this->jur)->get(route('admin.impor.template'))->assertOk();
    $berkas = storage_path('framework/testing/calon-unggah.xlsx');
    @mkdir(dirname($berkas), 0775, true);
    file_put_contents($berkas, $res->getContent());
    $x = IOFactory::load($berkas);
    $x->getSheetByName('Data')->fromArray([
        ['14301', '711430126901', 'Calon Satu', 'Manado, 13 Januari 2004', 'P', 'Kristen', '3,75', 'Pujian', '', '', 'satu@example.com', '081234567890'],
        ['14301', '711430126902', 'Calon Tanpa Agama', 'Tomohon, 2 Februari 2004', 'L', '', '3,50', 'Pujian', '', '', '', ''],
        ['13311', '711331126903', 'Calon Gizi', 'Manado, 1 Mei 2004', 'L', 'Islam', '3,50', 'Pujian', '', '', '', ''],
        ['14301', '711430126904', 'Calon Tanggal Salah', 'Manado', 'L', 'Islam', '3,50', 'Pujian', '', '', '', ''],
    ], null, 'A2');
    (new Xlsx($x))->save($berkas);

    $s = app(CalonWisudawanService::class);
    $h = $s->unggah($berkas, $this->jur);
    $lagi = $s->unggah($berkas, $this->jur);
    @unlink($berkas);

    expect($h['galat'])->toBeNull()->and($h['baru'])->toBe(2)->and(array_column($h['ditolak'], 'nim'))->toBe(['711331126903', '711430126904'])
        ->and($lagi['baru'])->toBe(0)->and($lagi['diperbarui'])->toBe(2)
        ->and(CalonWisudawan::count())->toBe(2)->and(Lulusan::count())->toBe(0);

    // Yang belum lengkap tidak ikut terkirim, alasannya disebut.
    $r = $s->ajukan(CalonWisudawan::pluck('id')->all(), $this->jur);
    expect($r['ok'])->toBe(1)->and($r['gagal'][0])->toContain('Calon Tanpa Agama')->toContain('agama');
});
