<?php

use App\Livewire\Admin\Sumpah;
use App\Livewire\Admin\SumpahAlumni;
use App\Livewire\Admin\SumpahPengaturan;
use App\Models\BukuAlumni;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\OrganisasiProfesi;
use App\Models\Pengaturan;
use App\Models\Prodi;
use App\Models\SumpahAcara;
use App\Models\User;
use App\Services\BukuAlumniService;
use App\Services\FormatSumprof;
use App\Services\SumpahNaskahPdf;
use App\Services\SumpahService;
use App\Support\Tanggal;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create([
        'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI',
        'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20', 'tanggal_wisuda' => '2027-01-20',
    ]);
    imporContoh();
    $this->l = Lulusan::where('nim', '711430122002')->first();
});

it('hanya membuka buku alumni untuk pengguna yang masuk', function () {
    $this->get(route('buku.rak'))->assertRedirect(route('lulusan.masuk'));
    $this->get(route('buku.baca', 2026))->assertRedirect(route('lulusan.masuk'));
    $this->get(route('buku.pdf', 2026))->assertRedirect(route('lulusan.masuk'));

    $this->actingAs($this->l, 'lulusan')->get(route('buku.rak'))->assertOk()->assertSee('Lulusan 2026');
    $this->get(route('buku.baca', 2026))->assertOk()->assertSee('Christy Anggelia Lasut');
});

it('membuka buku untuk petugas yang sudah memasang 2FA', function () {
    $this->actingAs(petugas('admin_jurusan', 'Gizi'))->get(route('buku.baca', 2026))->assertOk();

    $tanpa2fa = User::factory()->create(['two_factor_confirmed_at' => null]);
    $tanpa2fa->assignRole('admin_tracer');
    $this->actingAs($tanpa2fa)->get(route('buku.baca', 2026))->assertRedirect(route('security.edit'));
});

it('menyusun buku 2 alumni per halaman, urut prodi lalu nama A–Z, dengan daftar isi bernomor halaman', function () {
    $b = app(BukuAlumniService::class)->susun(2026, untukCetak: true);
    $hal = collect($b['halaman']);
    $alumni = $hal->where('jenis', 'alumni');

    expect($hal->first()['jenis'])->toBe('sampul')
        ->and($hal[1]['jenis'])->toBe('sambutan')
        ->and($hal[2]['jenis'])->toBe('daftar_isi')
        ->and($alumni->every(fn ($h) => count($h['alumni']) >= 1 && count($h['alumni']) <= BukuAlumniService::PER_HALAMAN))->toBeTrue()
        ->and($alumni->sum(fn ($h) => count($h['alumni'])))->toBe(Lulusan::count());

    // Urutan: prodi (urutan master), predikat (Pujian → Sangat Memuaskan → lainnya), lalu nama A–Z.
    $urutan = Prodi::pluck('urutan', 'nama_singkat');
    $daftar = $alumni->flatMap(fn ($h) => array_map(fn ($a) => [$urutan[$a['prodi']], BukuAlumniService::peringkatPredikat($a['predikat']), Str::lower(Str::ascii($a['nama']))], $h['alumni']))->values()->all();
    $terurut = $daftar;
    usort($terurut, fn ($x, $y) => $x <=> $y);
    expect($daftar)->toBe($terurut);

    // Halaman di daftar isi menunjuk halaman pertama prodi itu; halaman penuh kecuali terakhir per prodi.
    foreach ($b['daftar_isi'] as $d) {
        expect($hal[$d['halaman'] - 1]['prodi'])->toBe($d['prodi']);
        $milik = $alumni->where('prodi', $d['prodi'])->values();
        expect($milik->slice(0, -1)->every(fn ($h) => count($h['alumni']) === BukuAlumniService::PER_HALAMAN))->toBeTrue();
    }
});

it('membuat PDF buku A4 tegak dengan jumlah halaman sesuai 2 alumni per halaman', function () {
    $b = app(BukuAlumniService::class)->susun(2026, untukCetak: true);
    $pdf = $this->actingAs($this->l, 'lulusan')->get(route('buku.pdf', 2026));
    $pdf->assertOk()->assertHeader('content-type', 'application/pdf');

    $isi = $pdf->getContent();
    expect(preg_match_all('/\/Type\s*\/Page[^s]/', $isi))->toBe(count($b['halaman']))
        ->and($isi)->toMatch('/MediaBox \[0 0 595\.2\d* 841\.8\d*\]/');   // 210 × 297 mm
});

it('menampilkan halaman sambutan direktur dengan foto, nama, dan jabatan yang diatur akademik', function () {
    Storage::fake('local');
    $akademik = petugas('admin_direktorat');

    // Alumni dan admin jurusan tidak boleh mengubah.
    $this->actingAs($this->l, 'lulusan')->post(route('buku.direktur'), ['nama' => 'X'])->assertForbidden();
    $this->actingAs(petugas('admin_jurusan', 'Gizi'), 'web')->post(route('buku.direktur'), ['nama' => 'X'])->assertForbidden();

    $this->actingAs($akademik, 'web')->post(route('buku.direktur'), [
        'nama' => 'Dr. Direktur Uji, S.Kp., M.Si.',
        'foto' => UploadedFile::fake()->image('direktur.png', 300, 400),
    ])->assertRedirect()->assertSessionHasNoErrors();

    Storage::disk('local')->assertExists(BukuAlumniService::FOTO_DIREKTUR);
    expect(Pengaturan::ambil('buku_direktur_nama'))->toBe('Dr. Direktur Uji, S.Kp., M.Si.')
        ->and(BukuAlumniService::direktur()['jabatan'])->toBe('Direktur Poltekkes Kemenkes Manado');

    $this->get(route('buku.foto-direktur'))->assertOk();
    $this->actingAs($this->l, 'lulusan')->get(route('buku.foto-direktur'))->assertOk();
    $this->get(route('buku.baca', 2026))->assertOk()->assertSee('Dr. Direktur Uji, S.Kp., M.Si.')->assertSee('foto-direktur?v=', false);

    // PDF memuat halaman sambutan walau teks sambutan belum diisi.
    $b = app(BukuAlumniService::class)->susun(2026, untukCetak: true);
    expect($b['direktur']['foto'])->toEndWith('foto-direktur.jpg');
    $pdf = $this->get(route('buku.pdf', 2026))->assertOk()->getContent();
    expect(preg_match_all('/\/Type\s*\/Page[^s]/', $pdf))->toBe(count($b['halaman']));

    $this->actingAs($akademik, 'web')->post(route('buku.direktur'), ['hapus_foto' => '1'])->assertRedirect();
    Storage::disk('local')->assertMissing(BukuAlumniService::FOTO_DIREKTUR);
    $this->get(route('buku.foto-direktur'))->assertNotFound();
});

it('menghormati pilihan alumni menyembunyikan tanggal lahir', function () {
    $this->actingAs($this->l, 'lulusan')->post(route('lulusan.privasi'), ['tampilkan_tgl_lahir' => '0'])->assertRedirect();
    $kartu = app(BukuAlumniService::class)->kartu($this->l->fresh());
    expect($kartu['lahir'])->toBe($this->l->tempat_lahir)->not->toContain('2002');
});

it('menampilkan email di kartu buku alumni dan menghormati pilihan menyembunyikannya', function () {
    $this->l->update(['email' => 'alumni.uji@example.com']);
    expect(app(BukuAlumniService::class)->kartu($this->l->fresh())['email'])->toBe('alumni.uji@example.com');

    // Halaman draft lulusan punya pilihan email; menyimpan satu pilihan tidak mengubah yang lain.
    $this->actingAs($this->l, 'lulusan')->post(route('lulusan.privasi'), ['tampilkan_tgl_lahir' => '1', 'tampilkan_email' => '0'])
        ->assertRedirect()->assertSessionHas('pesan', 'Buku alumni: tanggal lahir ditampilkan, email disembunyikan.');
    $l = $this->l->fresh();
    expect($l->tampilkan_email)->toBeFalse()->and($l->tampilkan_tgl_lahir)->toBeTrue()
        ->and(app(BukuAlumniService::class)->kartu($l)['email'])->toBe('–');

    $this->post(route('lulusan.privasi'), ['tampilkan_tgl_lahir' => '0']);
    expect($this->l->fresh()->tampilkan_email)->toBeFalse();

    // Tanpa email tercatat → tanda strip.
    $this->l->update(['email' => null, 'tampilkan_email' => true]);
    expect(app(BukuAlumniService::class)->kartu($this->l->fresh())['email'])->toBe('–');
});

it('menyembunyikan buku yang belum terbit dari alumni', function () {
    BukuAlumni::create(['tahun_lulus' => 2026, 'judul' => 'Buku Alumni Lulusan 2026', 'terbit' => false]);
    $this->actingAs($this->l, 'lulusan')->get(route('buku.baca', 2026))->assertNotFound();
    $this->actingAs(petugas('admin_direktorat'), 'web')->get(route('buku.baca', 2026))->assertOk();
});

it('menyiapkan acara sumpah dengan peserta prodi wajib sumpah per agama', function () {
    $akademik = petugas('admin_direktorat');
    Livewire::actingAs($akademik)->test(Sumpah::class)
        ->set('form.pejabat', 'Direktur')
        ->set('form.tahun_lulus', 2026)
        ->call('simpan')->assertHasNoErrors();

    $a = SumpahAcara::first();
    $ners = Lulusan::whereHas('prodi', fn ($q) => $q->where('wajib_sumpah', true)->orWhereNotNull('organisasi_profesi_id'))->count();
    expect($ners)->toBeGreaterThan(0)->and($a->peserta()->count())->toBe($ners);

    $kelompok = app(SumpahService::class)->perAgama($a);
    expect($kelompok->flatten()->count())->toBe($ners);

    $this->actingAs($akademik)->get(route('admin.sumpah.dokumen', [$a, 'daftar-hadir']))->assertOk()->assertHeader('content-type', 'application/pdf');

    $p = $a->peserta()->first();
    $this->get(URL::signedRoute('admin.sumpah.hadir', $p))->assertOk()->assertSee('Hadir dicatat');
    expect($p->fresh()->hadir_at)->not->toBeNull();
    $this->get(route('admin.sumpah.hadir', $p))->assertForbidden();   // tanpa tanda tangan URL

    $this->actingAs(petugas('admin_jurusan', 'Keperawatan'))->get(route('admin.sumpah'))->assertForbidden();
});

it('membuat satu buku per gelombang bila setahun ada dua gelombang', function () {
    $g1 = GelombangYudisium::create([
        'nama' => 'Tahap I', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI-1',
        'tanggal_lulus' => '2026-09-15', 'tanggal_ijazah' => '2026-10-02', 'tanggal_wisuda' => '2026-10-02',
    ]);
    $pindah = Lulusan::where('nim', '!=', $this->l->nim)->first();
    $pindah->update(['gelombang_id' => $g1->id]);
    $tetap = Lulusan::whereNotIn('id', [$this->l->id, $pindah->id])->first();

    $this->actingAs($this->l, 'lulusan')->get(route('buku.rak'))->assertOk()
        ->assertSee('Lulusan 2026 · Gelombang 1')->assertSee('Lulusan 2026 · Gelombang 2');
    $this->get(route('buku.baca', 2026))->assertRedirect(route('buku.rak'));
    $this->get(route('buku.baca', [2026, 1]))->assertOk()->assertSee($pindah->nama)->assertDontSee($tetap->nama);
    $this->get(route('buku.baca', [2026, 2]))->assertOk()->assertSee($tetap->nama)->assertDontSee($pindah->nama);
    $this->get(route('buku.baca', [2026, 3]))->assertNotFound();
    expect(app(BukuAlumniService::class)->urlBuku($this->l->fresh()))->toBe(route('buku.baca', [2026, 2]));
    $this->get(route('buku.pdf.gelombang', [2026, 1]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

it('menulis tanggal naskah dengan huruf', function () {
    expect(Tanggal::kalimat(new DateTime('2026-12-07')))->toBe('hari Senin, tanggal tujuh bulan Desember tahun dua ribu dua puluh enam')
        ->and(Tanggal::kalimat(new DateTime('2026-09-15')))->toBe('hari Selasa, tanggal lima belas bulan September tahun dua ribu dua puluh enam')
        ->and(Tanggal::terbilang(1911))->toBe('seribu sembilan ratus sebelas');
});

it('mencetak naskah sumpah/janji resmi per peserta dengan tanda tangan saksi', function () {
    Storage::fake('local');
    $akademik = petugas('admin_direktorat');
    $op = 'o'.OrganisasiProfesi::where('singkatan', 'PPNI')->value('id');
    Livewire::actingAs($akademik)->test(SumpahPengaturan::class)
        ->set("op.{$op}.wakil", 'Wakil Fiktif PPNI')->set("ttdOp.{$op}", UploadedFile::fake()->image('ttd.png', 400, 200))->call('simpan')->assertHasNoErrors();

    Livewire::actingAs($akademik)->test(Sumpah::class)
        ->set('form.pejabat', 'Direktur')->set('form.tahun_lulus', 2026)->set('form.waktu', '2026-12-07T09:00')
        ->set('form.rohaniawan.Islam', 'Rohaniwan Fiktif')->set('form.rohaniawan.Kristen', 'Pdt. Fiktif')->set('form.rohaniawan.Katolik', 'Pastor Fiktif')
        ->set('form.nomor_naskah.Kristen', 'PP.07.02/UJI/2026')
        ->call('simpan')->assertHasNoErrors();

    $f = GelombangYudisium::first()->format_sumpah;
    expect($f['op'][$op]['wakil'])->toBe('Wakil Fiktif PPNI');
    Storage::disk('local')->assertExists($f['op'][$op]['ttd']);

    $a = SumpahAcara::first();
    expect($a->nomor_naskah)->toBe(['Kristen' => 'PP.07.02/UJI/2026']);
    $siap = $a->peserta()->with('lulusan.prodi')->get()->filter(fn ($p) => SumpahNaskahPdf::kendala($p, $a) === null);
    expect($siap)->not->toBeEmpty();

    $pdf = $this->actingAs($akademik)->get(route('admin.sumpah.naskah', $a));
    $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr_count($pdf->getContent(), '/Type /Page'.chr(10)) + substr_count($pdf->getContent(), '/Type /Page '))->toBeGreaterThanOrEqual(1);

    $satu = $siap->first();
    $this->get(route('admin.sumpah.naskah', [$a, 'peserta' => $satu->id]))->assertOk();
    $this->actingAs(petugas('admin_jurusan', 'Keperawatan'))->get(route('admin.sumpah.naskah', $a))->assertForbidden();
});

it('menahan naskah bila agama atau profesi belum siap', function () {
    $a = SumpahAcara::create(['nama' => 'Uji', 'waktu' => '2026-12-07 09:00', 'tempat' => 'Aula', 'pejabat' => 'Direktur',
        'tahun_lulus' => 2026, 'prodi_ids' => [], 'rohaniawan' => ['Islam' => 'Rohaniwan Fiktif']]);
    $l = Lulusan::whereHas('prodi', fn ($q) => $q->whereNotNull('organisasi_profesi_id'))->first();
    $p = $a->peserta()->create(['lulusan_id' => $l->id]);

    $l->update(['agama' => 'Buddha']);
    expect(SumpahNaskahPdf::kendala($p->fresh('lulusan.prodi'), $a))->toBe('naskah agama Buddha belum tersedia');
    $l->update(['agama' => 'Kristen']);
    expect(SumpahNaskahPdf::kendala($p->fresh('lulusan.prodi'), $a))->toBe('rohaniwan Kristen belum diisi di Pengaturan format');
    $l->update(['agama' => 'Islam']);
    expect(SumpahNaskahPdf::kendala($p->fresh('lulusan.prodi'), $a))->toBeNull();
    $l->prodi->update(['organisasi_profesi_id' => null]);
    expect(SumpahNaskahPdf::kendala($p->fresh('lulusan.prodi'), $a))->toContain('Data Master');

    $this->actingAs(petugas('admin_direktorat'))->get(route('admin.sumpah.naskah', $a))->assertStatus(422);
});

it('mengatur format sumprof lalu mencetak naskah per gelombang dari menu alumni', function () {
    Storage::fake('local');
    $akademik = petugas('admin_direktorat');
    $g = GelombangYudisium::first();
    $op = 'o'.OrganisasiProfesi::where('singkatan', 'PPNI')->value('id');

    Livewire::actingAs($akademik)->test(SumpahPengaturan::class)
        ->set('rohaniwan.Islam', 'Rohaniwan Fiktif Islam')->set('rohaniwan.Kristen', 'Pdt. Fiktif')->set('rohaniwan.Katolik', 'Pastor Fiktif')
        ->set('ttdDirektur', UploadedFile::fake()->image('dir.png', 400, 200))
        ->set('ttdRohaniwan.Islam', UploadedFile::fake()->image('r.png', 300, 150))
        ->set("op.{$op}.wakil", 'Wakil Fiktif')
        ->set('tanggalSumpah', '2026-12-08')->set('nomor.Kristen', '3752')->set('nomor.Islam', 'NO/LAIN/2026')
        ->call('simpan')->assertHasNoErrors();

    $f = $g->fresh()->format_sumpah;
    expect($f['rohaniwan']['Islam']['nama'])->toBe('Rohaniwan Fiktif Islam')->and($f['op'][$op]['wakil'])->toBe('Wakil Fiktif')->and($f['diperiksa'])->toBeTrue();
    Storage::disk('local')->assertExists($f['ttd_direktur']);
    expect($g->fresh())->tanggal_sumpah->format('Y-m-d')->toBe('2026-12-08')->nomor_sumpah->toBe(['Islam' => 'NO/LAIN/2026', 'Kristen' => 'PP.07.02/F.XXX/3752/2026']);
    $k = SumpahNaskahPdf::konteksGelombang($g->fresh());
    expect(SumpahNaskahPdf::nomor($k, 'Protestan'))->toBe('PP.07.02/F.XXX/3752/2026')->and(SumpahNaskahPdf::nomor($k, 'Hindu'))->toBe('');

    Livewire::actingAs($akademik)->test(SumpahAlumni::class)
        ->assertSet('gelombangId', $g->id)->assertSee('8 Desember 2026')->assertSee('Siap cetak');

    $this->actingAs($akademik)->get(route('admin.sumpah.naskah.gelombang', $g))->assertOk()->assertHeader('content-type', 'application/pdf');
    $l = Lulusan::where('gelombang_id', $g->id)->whereHas('prodi', fn ($q) => $q->whereNotNull('organisasi_profesi_id'))->where('agama', 'Islam')->first();
    $this->get(route('admin.sumpah.naskah.gelombang', [$g, 'lulusan' => $l->id]))->assertOk();
    $this->get(route('admin.sumpah.pengaturan'))->assertOk()->assertSee('Pengaturan format sumprof');

    // Draf: nomor dikosongkan walau gelombang sudah bernomor, tanpa gambar tanda tangan, dan tidak tertahan rohaniwan kosong.
    $kd = SumpahNaskahPdf::konteksGelombang($g->fresh(), true);
    expect(SumpahNaskahPdf::nomor($kd, 'Kristen'))->toBe('')->and($kd['ttd_direktur'])->toBeNull()->and($kd['ttd_rohaniwan'])->toBe([])
        ->and(SumpahNaskahPdf::kendalaLulusan($l, ['rohaniwan' => []] + $kd))->toBeNull()
        ->and(SumpahNaskahPdf::kendalaLulusan($l, ['rohaniwan' => []] + $k))->toContain('rohaniwan');
    $this->get(route('admin.sumpah.naskah.gelombang', [$g, 'draf' => 1]))->assertOk()
        ->assertHeader('content-disposition', 'inline; filename="draf-naskah-sumpah-'.str($g->nama)->slug().'.pdf"');
    $this->actingAs(petugas('admin_jurusan', 'Keperawatan'))->get(route('admin.sumpah.naskah.gelombang', $g))->assertForbidden();
});

it('menyimpan format sumprof per gelombang agar naskah lama tetap sama saat dicetak ulang', function () {
    Storage::fake('local');
    $akademik = petugas('admin_direktorat');
    $lama = GelombangYudisium::first();
    $op = 'o'.OrganisasiProfesi::where('singkatan', 'PPNI')->value('id');
    $gambar = fn () => UploadedFile::fake()->image('ttd.png', 300, 150);
    $buka = fn (GelombangYudisium $g) => Livewire::actingAs($akademik)->test(SumpahPengaturan::class)->set('gelombangId', $g->id);
    $buka($lama)->set('rohaniwan.Islam', 'Rohaniwan 2026')->set('ttdRohaniwan.Islam', $gambar())->set("op.{$op}.wakil", 'Wakil 2026')->set("ttdOp.{$op}", $gambar())
        ->set('ttdDirektur', $gambar())->set('nomor.Islam', '3755')->call('simpan')->assertHasNoErrors();
    $asli = $lama->fresh()->format_sumpah;

    // Gelombang tahun berikutnya tidak mewarisi nama 2026 diam-diam.
    $baru = GelombangYudisium::create(['nama' => 'Tahap I', 'tahun_akademik' => '2026/2027', 'nomor_sk' => 'SK-2027', 'tanggal_lulus' => '2027-09-15', 'tanggal_wisuda' => '2027-10-01']);
    $juga = GelombangYudisium::create(['nama' => 'Yudisium Juni', 'tahun_akademik' => '2026/2027', 'nomor_sk' => 'SK-2027B', 'tanggal_lulus' => '2027-06-26', 'tanggal_wisuda' => '2027-10-01']);
    expect(SumpahNaskahPdf::konteksGelombang($baru)['rohaniwan'])->toBe([]);
    $buka($baru)->assertSee('belum diatur')->assertSet('rohaniwan.Islam', '')->assertSet("op.{$op}.wakil", '');

    // Disalin, lalu rohaniwan dan OP diganti: tanda tangan orang lama tidak menempel pada nama baru.
    $lw = $buka($baru)->set('salinDari', $lama->id)->call('salin')->assertHasNoErrors()->assertSet('rohaniwan.Islam', 'Rohaniwan 2026')->assertSet('nomor.Islam', '')->assertSee('masih salinan dari Tahap II');
    expect($baru->fresh()->format_sumpah['rohaniwan']['Islam'])->toBe($asli['rohaniwan']['Islam'])->and($baru->fresh()->nomor_sumpah)->toBeNull();
    $lw->set('rohaniwan.Islam', 'Rohaniwan 2027')->set("op.{$op}.singkatan", 'OPB')->set("op.{$op}.nama", 'Organisasi Perawat Baru')->set("op.{$op}.wakil", 'Wakil 2027')
        ->set('ttdDirektur', $gambar())->set('samakan', true)->call('simpan')->assertHasNoErrors()->assertSee('Tanda tangan lama dilepas');
    $f = $baru->fresh()->format_sumpah;
    expect($f['rohaniwan']['Islam'])->toEqual(['nama' => 'Rohaniwan 2027', 'ttd' => null])->and($f['op'][$op]['ttd'])->toBeNull()
        ->and($f['ttd_direktur'])->not->toBe($asli['ttd_direktur'])->and($juga->fresh()->format_sumpah)->toEqual($f);

    // Naskah 2026 utuh: nama, OP, dan berkas tanda tangannya.
    expect($lama->fresh()->format_sumpah)->toEqual($asli)
        ->and(array_keys(FormatSumprof::untuk($lama->fresh())['rohaniwan']))->toBe(['Islam', 'Kristen', 'Katolik', 'Hindu']);
    Storage::disk('local')->assertExists([$asli['ttd_direktur'], $asli['rohaniwan']['Islam']['ttd'], $asli['op'][$op]['ttd']]);
    $l = Lulusan::where('gelombang_id', $lama->id)->whereHas('prodi', fn ($q) => $q->where('organisasi_profesi_id', (int) substr($op, 1)))->first();
    OrganisasiProfesi::whereKey(substr($op, 1))->update(['nama' => 'Nama Diganti di Master']);
    $l->prodi->update(['sumpah_profesi' => 'Profesi Diganti di Master']);
    $p = FormatSumprof::prodi(SumpahNaskahPdf::konteksGelombang($lama->fresh())['format'], $l->prodi_id);
    expect($p['op'])->toMatchArray(['singkatan' => 'PPNI', 'nama' => 'Persatuan Perawat Nasional Indonesia', 'wakil' => 'Wakil 2026'])->and($p['profesi'])->not->toContain('Master');

    // Menghapus tanda tangan di satu gelombang tidak menghapus berkas yang masih dipakai gelombang lain.
    $buka($baru)->set('salinDari', $lama->id)->call('salin')->call('hapusTtd', 'direktur');
    expect($baru->fresh()->format_sumpah['ttd_direktur'])->toBeNull();
    Storage::disk('local')->assertExists($asli['ttd_direktur']);
    $buka($lama)->call('hapusTtd', 'direktur');
    Storage::disk('local')->assertMissing($asli['ttd_direktur']);
});

it('memindahkan format sumprof bersama ke setiap gelombang ber-SK', function () {
    $g = GelombangYudisium::first();
    $g->update(['nomor_sumpah' => ['Islam' => 'X']]);
    $lain = GelombangYudisium::create(['nama' => 'Tahap I', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-1', 'tanggal_lulus' => '2026-09-15']);
    $calon = GelombangYudisium::create(['nama' => 'Tahap I', 'tahun_akademik' => '2026/2027', 'tanggal_lulus' => '2027-09-15', 'tanggal_sementara' => true]);
    DB::table('pengaturan')->insert([['kunci' => 'sumprof_rohaniwan_Islam', 'nilai' => 'Rohaniwan Lama'], ['kunci' => 'sumprof_ttd_direktur', 'nilai' => 'sumpah/ttd/direktur.png']]);
    OrganisasiProfesi::where('singkatan', 'PPNI')->update(['wakil_nama' => 'Wakil Lama']);

    (require database_path('migrations/2026_12_28_000030_gelombang_format_sumpah.php'))->isi();
    $f = $g->fresh()->format_sumpah;
    expect($f['rohaniwan']['Islam']['nama'])->toBe('Rohaniwan Lama')->and($f['ttd_direktur'])->toBe('sumpah/ttd/direktur.png')
        ->and(collect($f['op'])->firstWhere('singkatan', 'PPNI')['wakil'])->toBe('Wakil Lama')->and($f['diperiksa'])->toBeTrue()
        ->and($lain->fresh()->format_sumpah['diperiksa'])->toBeFalse()->and($calon->fresh()->format_sumpah)->toBeNull();
    Livewire::actingAs(petugas('admin_direktorat'))->test(SumpahAlumni::class)->set('gelombangId', $lain->id)->assertSee('masih salinan dari format bersama');
});

it('menampilkan predikat dan mendahulukan Pujian, lalu Sangat Memuaskan, di setiap prodi', function () {
    $prodiId = Lulusan::groupBy('prodi_id')->havingRaw('count(*) >= 3')->value('prodi_id');
    $isi = Lulusan::where('prodi_id', $prodiId)->orderByDesc('nama')->take(3)->get();
    $isi[0]->forceFill(['predikat' => 'Memuaskan'])->save();
    $isi[1]->forceFill(['predikat' => 'Sangat Memuaskan'])->save();
    $isi[2]->forceFill(['predikat' => 'Pujian'])->save();
    Lulusan::where('prodi_id', $prodiId)->whereNotIn('id', $isi->pluck('id'))->update(['predikat' => 'Memuaskan']);

    $b = app(BukuAlumniService::class)->susun(2026, untukCetak: true);
    $kartu = collect($b['halaman'])->where('jenis', 'alumni')->where('prodi_id', $prodiId)->flatMap(fn ($h) => $h['alumni'])->values();

    expect($kartu[0]['nim'])->toBe($isi[2]->nim)->and($kartu[0]['predikat'])->toBe('Pujian')
        ->and($kartu[1]['nim'])->toBe($isi[1]->nim)->and($kartu[1]['predikat'])->toBe('Sangat Memuaskan');
});

it('menggabungkan yudisium berbeda yang diwisuda bersama dalam satu buku, dan menulis tanggal wisuda', function () {
    $gAsal = $this->l->gelombang;
    $gAsal->update(['tanggal_wisuda' => '2026-10-02']);
    $gMei = GelombangYudisium::create([
        'nama' => 'Yudisium Mei', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI-MEI',
        'tanggal_lulus' => '2026-05-25', 'tanggal_wisuda' => '2026-10-02',
    ]);
    $susulan = Lulusan::where('id', '!=', $this->l->id)->first();
    $susulan->update(['gelombang_id' => $gMei->id]);

    expect(app(BukuAlumniService::class)->wisudaTahun(2026))->toHaveCount(1);
    $b = app(BukuAlumniService::class)->susun(2026, untukCetak: true);
    $alumni = collect($b['halaman'])->where('jenis', 'alumni');
    expect($alumni->flatMap(fn ($h) => array_column($h['alumni'], 'nim')))->toContain($susulan->nim, $this->l->nim)
        ->and($alumni->first()['wisuda'])->toBe('Wisuda 2 Oktober 2026')
        ->and($b['gelombang'])->toBe('Wisuda 2 Oktober 2026');

    $this->actingAs($this->l, 'lulusan')->get(route('buku.rak'))->assertOk()
        ->assertSee('Wisuda 2 Oktober 2026')->assertDontSee('Gelombang 2');
    $this->get(route('buku.baca', 2026))->assertOk();
});
