<?php

use App\Enums\TahapIjazah;
use App\Enums\TahapSumprof;
use App\Livewire\Admin\DataMaster;
use App\Livewire\Admin\Impor;
use App\Livewire\Admin\IsiPin;
use App\Livewire\Admin\LulusanDetail;
use App\Livewire\Admin\Verifikasi;
use App\Models\DokumenSk;
use App\Models\GelombangYudisium;
use App\Models\Jurusan;
use App\Models\Lulusan;
use App\Models\Penandatangan;
use App\Services\BukuAlumniService;
use App\Services\YudisiumImporter;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Activitylog\Models\Activity;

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
        'ttd_nama' => $png, 'ttd_nim' => $png, 'ttd_ttl' => $png, 'nik_ok' => '1',
        'judul_tugas_akhir' => 'Hubungan Pola Tidur dengan Prestasi Belajar Mahasiswa Fiktif',
    ])->assertSessionHasNoErrors()->assertRedirect(route('lulusan.draft'));

    $l->refresh();
    expect($l->tahap)->toBe(TahapIjazah::DikirimLulusan)
        ->and($l->judul_tugas_akhir)->toBe('Hubungan Pola Tidur dengan Prestasi Belajar Mahasiswa Fiktif')
        ->and(app(BukuAlumniService::class)->kartu($l)['judul'])->toBe($l->judul_tugas_akhir);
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

it('masuk lulusan dengan isian tanggal, bulan, tahun terpisah', function () {
    imporContoh();
    $l = Lulusan::where('nim', '711430122002')->first();   // lahir 22 Juli 2002 (fiktif)

    $this->get(route('lulusan.masuk'))->assertOk()->assertSee('name="lahir_bln"', false)->assertSee('Juli');
    $this->post(route('lulusan.masuk.kirim'), ['nim' => $l->nim, 'lahir_tgl' => '31', 'lahir_bln' => '2', 'lahir_thn' => '2002'])
        ->assertSessionHasErrors(['tanggal_lahir' => 'Tanggal lahir tidak ada di kalender. Periksa tanggal dan bulan.']);
    $this->post(route('lulusan.masuk.kirim'), ['nim' => $l->nim, 'lahir_tgl' => '7', 'lahir_bln' => '22', 'lahir_thn' => '2002'])
        ->assertSessionHasErrors('tanggal_lahir');                // bulan/hari tertukar ditolak
    $this->post(route('lulusan.masuk.kirim'), ['nim' => $l->nim, 'lahir_tgl' => '22', 'lahir_bln' => '7', 'lahir_thn' => '2002'])
        ->assertRedirect(route('lulusan.draft'));
    $this->assertAuthenticatedAs($l, 'lulusan');
});

it('admin jurusan mengoreksi nama, NIM, dan tanggal lahir; pengubah tercatat', function () {
    imporContoh();
    $l = Lulusan::with('prodi.jurusan')->where('nim', '711430122002')->first();
    $admin = petugas('admin_jurusan', $l->prodi->jurusan->nama);
    $this->actingAs($admin, 'web');

    Livewire\Livewire::test(LulusanDetail::class, ['lulusan' => $l])
        ->set('ubahData', true)
        ->set('data.nim', '711490125001')->call('simpanData')->assertHasErrors(['data.nim' => 'unique'])
        ->set('data.nama', 'Christy Anggelia Lasut Koreksi')->set('data.nim', '7114 3012 2099')->set('data.tanggal_lahir', '2002-07-23')
        ->call('simpanData')->assertHasNoErrors();

    $l->refresh();
    expect($l->nama)->toBe('Christy Anggelia Lasut Koreksi')->and($l->nim)->toBe('711430122099')->and($l->tanggal_lahir)->toBe('2002-07-23');

    $r = $l->riwayat()->where('kejadian', 'Data dikoreksi')->latest('id')->first();
    expect($r->oleh_nama)->toBe($admin->name)->and($r->oleh_tipe)->toBe('user')
        ->and($r->data['nim'])->toEqualCanonicalizing(['lama' => '711430122002', 'baru' => '711430122099'])
        ->and($r->data['nama']['lama'])->toBe('Christy Anggelia Lasut');

    $log = Activity::where('description', 'Koreksi data lulusan')->latest('id')->first();
    expect($log->causer_id)->toBe($admin->id)->and($log->properties['perubahan'])->toHaveKeys(['nama', 'nim', 'tanggal_lahir']);
});

it('mengarahkan lulusan yang sudah masuk dari halaman masuk ke draft', function () {
    imporContoh();
    $this->actingAs(Lulusan::first(), 'lulusan')->get(route('lulusan.masuk'))->assertRedirect(route('lulusan.draft'));
});

it('admin mengubah dan mengganti ketua jurusan; pejabat lama otomatis diakhiri', function () {
    $gizi = Jurusan::where('nama', 'Gizi')->value('id');
    $this->actingAs(petugas('super_admin'), 'web');
    // Tidak bergantung pada berkas DUK privat (tidak ada di CI): buat pejabat sendiri.
    Penandatangan::where('jabatan', 'kajur')->where('jurusan_id', $gizi)->delete();
    $lama = Penandatangan::create(['jabatan' => 'kajur', 'jurusan_id' => $gizi, 'nama_gelar' => 'Dr. Muksin Pasambuna, S.Pd., M.Si.', 'nip' => '19700101 199001 1 001', 'mulai' => '2025-01-01']);

    $c = Livewire\Livewire::test(DataMaster::class)->set('tab', 'ttd')
        ->call('ubahTtd', $lama->id)->set('ttd.nama_gelar', 'Dr. Muksin Pasambuna, S.Pd., M.Si., Ph.D.')->call('simpanTtd')->assertHasNoErrors();
    expect($lama->fresh()->nama_gelar)->toBe('Dr. Muksin Pasambuna, S.Pd., M.Si., Ph.D.');

    $c->set('ttd', ['jabatan' => 'kajur', 'jurusan_id' => $gizi, 'nama_gelar' => 'Kajur Baru Fiktif, M.Gz.', 'nip' => '19800101 200501 1 001', 'mulai' => '2027-03-01', 'selesai' => null])
        ->call('simpanTtd')->assertHasNoErrors();
    expect($lama->fresh()->selesai->toDateString())->toBe('2027-02-28')
        ->and(Penandatangan::aktif('kajur', $gizi, new DateTime('2027-01-20'))->id)->toBe($lama->id)
        ->and(Penandatangan::aktif('kajur', $gizi, new DateTime('2027-03-05'))->nama_gelar)->toBe('Kajur Baru Fiktif, M.Gz.');
});

it('draft baru bisa dibuka setelah admin menetapkan tanggal ijazah dan membuka draft gelombang', function () {
    imporContoh();
    $l = Lulusan::where('nim', '711430122002')->first();
    $g = $l->gelombang;
    $g->update(['draft_dibuka' => false]);

    $this->actingAs($l, 'lulusan')->get(route('lulusan.draft'))->assertOk()->assertSee('Draft ijazah belum dibuka');
    $this->post(route('lulusan.buka'), ['siap' => '1'])->assertSessionHasErrors('siap');
    expect($l->tampilanDraft()->count())->toBe(0);

    $this->actingAs(petugas('super_admin'), 'web');
    $c = Livewire\Livewire::test(DataMaster::class)->call('ubahGel', $g->id)
        ->set('gel.tanggal_ijazah', null)->set('gel.draft_dibuka', true)->call('simpanGel')
        ->assertHasErrors(['gel.tanggal_ijazah' => 'required_if']);
    $c->set('gel.tanggal_ijazah', '2026-12-17')->call('simpanGel')->assertHasNoErrors();
    expect($g->fresh()->draftSiap())->toBeTrue()->and($g->fresh()->tanggal_ijazah->toDateString())->toBe('2026-12-17');

    $this->actingAs($l->fresh(), 'lulusan')->post(route('lulusan.buka'), ['siap' => '1'])->assertSessionHasNoErrors();
    expect($l->tampilanDraft()->count())->toBe(1);
});

it('menampilkan tahap sumpah profesi per gelombang di Cek Status', function () {
    imporContoh();
    $l = Lulusan::first();
    $l->gelombang->update(['tahap_sumprof' => TahapSumprof::Penandatanganan]);

    $this->get(route('cek-status', ['nim' => $l->nim]))->assertOk()
        ->assertSee('Naskah sumpah profesi · Penandatanganan')->assertSee('Dapat diambil');

    $l->gelombang->update(['tahap_sumprof' => null]);
    $this->get(route('cek-status', ['nim' => $l->nim]))->assertOk()->assertDontSee('Naskah sumpah profesi');
});

function kirimVerifikasi(array $ubah = [])
{
    $png = 'data:image/png;base64,'.base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

    return test()->post(route('lulusan.kirim'), array_merge([
        'pernyataan' => '1',
        'email' => 'lulusan.uji@example.com', 'email_confirmation' => 'lulusan.uji@example.com',
        'no_wa' => '0822 7110 4853',
        'foto' => UploadedFile::fake()->image('foto.jpg', 600, 800),
        'nama_ok' => '1', 'nim_ok' => '1', 'ttl_ok' => '1',
        'ttd_nama' => $png, 'ttd_nim' => $png, 'ttd_ttl' => $png,
        'judul_tugas_akhir' => 'Gambaran Pengetahuan Remaja tentang Gizi Seimbang (Data Fiktif)',
    ], $ubah));
}

it('meminta lulusan mengisi NIK bila kosong dan menyimpannya', function () {
    Storage::fake('local');
    imporContoh();
    $l = Lulusan::where('nim', '711430122002')->first();
    $l->nik = null;
    $l->save();
    $this->post(route('lulusan.masuk.kirim'), ['nim' => $l->nim, 'tanggal_lahir' => $l->tanggal_lahir]);
    $this->post(route('lulusan.buka'), ['siap' => '1']);
    $this->get(route('lulusan.draft'))->assertSee('NIK Anda belum tercatat')->assertSee('sama persis');

    kirimVerifikasi()->assertSessionHasErrors('nik_benar');
    kirimVerifikasi(['nik_benar' => '7171 0101 0101 9999', 'nik_benar_confirmation' => '7171010101019998'])->assertSessionHasErrors('nik_benar');
    kirimVerifikasi(['nik_benar' => '7171 0101 0101 9999', 'nik_benar_confirmation' => '7171010101019999'])->assertSessionHasNoErrors();

    $l->refresh();
    expect($l->nik)->toBe('7171010101019999')
        ->and($l->verifikasiTerakhir->nik_status)->toBe('diisi')
        ->and(Lulusan::cariNik('7171010101019999')?->id)->toBe($l->id);
});

it('mencatat usulan NIK lain tanpa menimpa, lalu admin jurusan menerapkannya', function () {
    Storage::fake('local');
    imporContoh();
    $l = Lulusan::where('nim', '711430122002')->first();
    $lama = $l->nik;
    $this->post(route('lulusan.masuk.kirim'), ['nim' => $l->nim, 'tanggal_lahir' => $l->tanggal_lahir]);
    $this->post(route('lulusan.buka'), ['siap' => '1']);
    $this->get(route('lulusan.draft'))->assertSee(substr($lama, -4))->assertDontSee($lama);

    kirimVerifikasi(['nik_ok' => '0', 'nik_benar' => '7171010101018888', 'nik_benar_confirmation' => '7171010101018888'])->assertSessionHasErrors('bukti_nik');
    kirimVerifikasi(['nik_ok' => '0', 'nik_benar' => '7171010101018888', 'nik_benar_confirmation' => '7171010101018888',
        'bukti_nik' => UploadedFile::fake()->image('ktp.jpg', 400, 300)])->assertSessionHasNoErrors();

    $l->refresh();
    $v = $l->verifikasiTerakhir;
    expect($l->nik)->toBe($lama)
        ->and($v->nik_status)->toBe('koreksi')->and($v->semuaSesuai())->toBeFalse()
        ->and($v->nikUsulan())->toBe('7171010101018888')
        ->and(json_encode($v->koreksi))->not->toContain('7171010101018888');
    $this->get(route('lulusan.lembar'))->assertOk();

    $this->actingAs(petugas('admin_jurusan', $l->prodi->jurusan->nama), 'web');
    Livewire\Livewire::test(LulusanDetail::class, ['lulusan' => $l])
        ->assertSee('7171010101018888')->call('terapkanNik')->assertSee('NIK usulan sudah diterapkan');
    expect($l->fresh()->nik)->toBe('7171010101018888');
});

it('menyediakan template calon per jurusan dan mengimpornya beserta kontak', function () {
    $admin = petugas('admin_jurusan', 'Keperawatan');
    $calon = GelombangYudisium::create(['nama' => 'Calon Maret 2027', 'tahun_akademik' => '2026/2027', 'tanggal_lulus' => '2027-03-15']);
    expect($calon->calon())->toBeTrue()->and($this->gelombang->calon())->toBeFalse();

    $res = $this->actingAs($admin)->get(route('admin.impor.template'))->assertOk();
    $berkas = storage_path('framework/testing/template-calon.xlsx');
    @mkdir(dirname($berkas), 0775, true);
    file_put_contents($berkas, $res->getContent());

    $x = IOFactory::load($berkas);
    $kode = collect($x->getSheetByName('Kode prodi')->toArray())->skip(1)->pluck(0)->filter()->values();
    expect($kode)->toContain('14901', '14301')->not->toContain('13311');
    expect($x->getSheetByName('Data')->getCell('A1')->getValue())->toBe('kode_prodi');

    $x->getSheetByName('Data')->fromArray([
        ['14301', '711430126901', 'Calon  Fiktif Satu', 'Manado, 13 Januari 2004', 'P', 'Kristen', '3,75', 'Pujian', '', '', 'calon.satu@example.com', '0812 3456 7890'],
        ['14301', '711430126902', 'Calon Fiktif Dua', 'Tomohon, 2 Februari 2004', 'L', 'Islam', '3,50', 'Pujian', '', '', 'bukan-email', '123'],
        ['13311', '711331126903', 'Calon Gizi', 'Manado, 1 Mei 2004', 'L', 'Islam', '3,50', 'Pujian', '', '', '', ''],
    ], null, 'A2');
    (new Xlsx($x))->save($berkas);

    $lap = app(YudisiumImporter::class)->impor($berkas, 'calon.xlsx', $calon, $admin);
    @unlink($berkas);

    expect($lap->jumlah_masuk)->toBe(2)->and($lap->jumlah_ditolak)->toBe(1)->and($lap->jumlah_ditandai)->toBe(1);
    $satu = Lulusan::where('nim', '711430126901')->first();
    expect($satu->email)->toBe('calon.satu@example.com')->and($satu->no_wa)->not->toBeNull()->and($satu->gelombang_id)->toBe($calon->id);
    expect(Lulusan::where('nim', '711430126902')->first()->email)->toBeNull();

    Livewire\Livewire::actingAs($admin)->test(Impor::class)->assertSee('calon (SK belum terbit)')->assertSee('Unduh template calon');
});

it('tetap menampilkan formulir setelah 10 menit dan gagal unggah foto tanpa memakai kuota', function () {
    Storage::fake('local');
    imporContoh();
    $l = Lulusan::where('nim', '711430122002')->first();

    $this->post(route('lulusan.masuk.kirim'), ['nim' => $l->nim, 'tanggal_lahir' => $l->tanggal_lahir]);
    $this->post(route('lulusan.buka'), ['siap' => '1']);
    expect($l->fresh()->tampilanDraft()->count())->toBe(1);

    $this->travel(25)->minutes();

    // Foto terlalu kecil → gagal validasi → kembali ke halaman draft.
    $this->from(route('lulusan.draft'))->post(route('lulusan.kirim'), [
        'foto' => UploadedFile::fake()->image('foto.jpg', 300, 400),
    ])->assertSessionHasErrors('foto')->assertRedirect(route('lulusan.draft'));

    $this->get(route('lulusan.draft'))
        ->assertOk()
        ->assertSee('Kirim &amp; Buat Lembar Verifikasi', false)
        ->assertSee('Formulir verifikasi tetap bisa dilanjutkan')
        ->assertDontSee('Sebelum membuka draft');
    $this->get(route('lulusan.draft.gambar'))->assertForbidden();
    expect($l->fresh()->tampilanDraft()->count())->toBe(1);
});

it('memisahkan daftar verifikasi menurut tahun dan gelombang', function () {
    imporContoh();
    $lama = GelombangYudisium::create([
        'nama' => 'Tahap I', 'tahun_akademik' => '2024/2025', 'nomor_sk' => 'SK-LAMA',
        'tanggal_lulus' => '2025-06-10', 'tanggal_ijazah' => '2025-07-01',
    ]);
    $pindah = Lulusan::where('nim', '711430122002')->first();
    $pindah->update(['gelombang_id' => $lama->id]);
    $total = Lulusan::count();

    $this->actingAs(petugas('admin_direktorat'), 'web');
    $komp = Livewire\Livewire::test(Verifikasi::class)->set('status', 'semua');

    $komp->set('tahun', 2025)->assertViewHas('daftar', fn ($d) => $d->total() === 1 && $d->first()->id === $pindah->id)
        ->assertViewHas('semuaGelombang', fn ($g) => $g->pluck('id')->all() === [$lama->id]);
    $komp->set('tahun', 2026)->assertViewHas('daftar', fn ($d) => $d->total() === $total - 1);
    $komp->set('tahun', null)->set('gelombang', $lama->id)->assertViewHas('daftar', fn ($d) => $d->total() === 1);
    // Ganti tahun yang tidak memuat gelombang terpilih → pilihan gelombang dikosongkan.
    $komp->set('tahun', 2026)->assertSet('gelombang', null);
});

it('mengingatkan lulusan belum ada PIN per gelombang dengan periode sebelumnya didahulukan', function () {
    imporContoh();
    $lama = GelombangYudisium::create([
        'nama' => 'Tahap I', 'tahun_akademik' => '2024/2025', 'nomor_sk' => 'SK-LAMA',
        'tanggal_lulus' => '2025-06-10', 'tanggal_ijazah' => '2025-07-01',
    ]);
    $tertinggal = Lulusan::whereNull('pin_hash')->first();
    $tertinggal->update(['gelombang_id' => $lama->id]);
    $belumBaru = Lulusan::whereNull('pin_hash')->where('gelombang_id', $this->gelombang->id)->count();

    $this->actingAs(petugas('admin_direktorat'), 'web');
    $this->get(route('admin.dasbor'))->assertOk()
        ->assertSee('Pengingat: '.($belumBaru + 1).' lulusan belum ada PIN')
        ->assertSee('1 di antaranya dari periode sebelumnya')
        ->assertSeeInOrder(['Tahap I · 2025', 'Periode sebelumnya', 'Tahap II · 2026'])
        ->assertSee(route('admin.isi-pin', ['gel' => $lama->id]), false);

    // Isi PIN langsung membuka gelombang terlama yang masih kurang PIN.
    Livewire\Livewire::test(IsiPin::class)
        ->assertSet('gelombangId', $lama->id)
        ->assertViewHas('jumlah', 1)
        ->assertSee($tertinggal->nim);

    // Setelah PIN gelombang lama lengkap, tanda periode sebelumnya hilang.
    $tertinggal->update(['gelombang_id' => $this->gelombang->id]);
    $this->get(route('admin.dasbor'))->assertDontSee('dari periode sebelumnya');
});

it('menyimpan dokumen SK lulusan di Data Master; berkas privat hanya untuk petugas data master', function () {
    Storage::fake('local');
    $g = GelombangYudisium::create(['nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'tanggal_lulus' => '2026-12-07']);
    $akademik = petugas('admin_direktorat');
    $pdf = UploadedFile::fake()->create('SK LULUSAN Tahap II.pdf', 900, 'application/pdf');

    Livewire\Livewire::actingAs(petugas('admin_jurusan', 'Gizi'))->test(DataMaster::class)->set('tab', 'sk')
        ->assertDontSee('Unggah dokumen SK')->call('simpanSk')->assertForbidden();

    Livewire\Livewire::actingAs($akademik)->test(DataMaster::class)->set('tab', 'sk')
        ->call('simpanSk')->assertHasErrors(['sk.nomor', 'sk.tanggal', 'sk.perihal', 'berkasSk'])
        ->set('sk', ['gelombang_id' => $g->id, 'jenis' => 'lulusan', 'nomor' => 'HK.02.03/F.XXX/3834/2026', 'tanggal' => '2026-12-17', 'perihal' => 'Penetapan Lulusan Tahap II'])
        ->set('berkasSk', UploadedFile::fake()->create('bukan.docx', 10))->call('simpanSk')->assertHasErrors('berkasSk')
        ->set('berkasSk', $pdf)->call('simpanSk')->assertHasNoErrors()
        ->assertSee('HK.02.03/F.XXX/3834/2026')->assertSee('SK Lulusan')->assertSee('Tahap II · 2026');

    $d = DokumenSk::sole();
    expect($d->gelombang_id)->toBe($g->id)->and($d->tanggal->toDateString())->toBe('2026-12-17');
    Storage::disk('local')->assertExists($d->path);

    $this->actingAs($akademik)->get(route('admin.dokumen-sk', $d))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs(petugas('admin_jurusan', 'Gizi'))->get(route('admin.dokumen-sk', $d))->assertOk();     // master.lihat
    $this->actingAs(petugas('admin_tracer'))->get(route('admin.dokumen-sk', $d))->assertForbidden();
    auth('web')->logout();
    $this->get(route('admin.dokumen-sk', $d))->assertRedirect();

    Livewire\Livewire::actingAs($akademik)->test(DataMaster::class)->set('tab', 'sk')->call('hapusSk', $d->id);
    expect(DokumenSk::count())->toBe(0);
    Storage::disk('local')->assertMissing($d->path);
});
