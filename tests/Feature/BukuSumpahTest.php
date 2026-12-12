<?php

use App\Livewire\Admin\Sumpah;
use App\Models\BukuAlumni;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Models\SumpahAcara;
use App\Models\User;
use App\Services\BukuAlumniService;
use App\Services\SumpahService;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

it('menyusun buku 3 alumni per halaman, urut prodi lalu nama A–Z, dengan daftar isi bernomor halaman', function () {
    $b = app(BukuAlumniService::class)->susun(2026, untukCetak: true);
    $hal = collect($b['halaman']);
    $alumni = $hal->where('jenis', 'alumni');

    expect($hal->first()['jenis'])->toBe('sampul')
        ->and($hal[1]['jenis'])->toBe('daftar_isi')
        ->and($alumni->every(fn ($h) => count($h['alumni']) >= 1 && count($h['alumni']) <= 3))->toBeTrue()
        ->and($alumni->sum(fn ($h) => count($h['alumni'])))->toBe(Lulusan::count());

    // Urutan: prodi (urutan master), lalu nama A–Z.
    $urutan = Prodi::pluck('urutan', 'nama_singkat');
    $daftar = $alumni->flatMap(fn ($h) => array_map(fn ($a) => [$urutan[$a['prodi']], Str::lower(Str::ascii($a['nama']))], $h['alumni']))->values()->all();
    $terurut = $daftar;
    usort($terurut, fn ($x, $y) => [$x[0], $x[1]] <=> [$y[0], $y[1]]);
    expect($daftar)->toBe($terurut);

    // Halaman di daftar isi menunjuk halaman pertama prodi itu; halaman penuh kecuali terakhir per prodi.
    foreach ($b['daftar_isi'] as $d) {
        expect($hal[$d['halaman'] - 1]['prodi'])->toBe($d['prodi']);
        $milik = $alumni->where('prodi', $d['prodi'])->values();
        expect($milik->slice(0, -1)->every(fn ($h) => count($h['alumni']) === 3))->toBeTrue();
    }
});

it('membuat PDF buku A4 tegak dengan jumlah halaman sesuai 3 alumni per halaman', function () {
    $b = app(BukuAlumniService::class)->susun(2026, untukCetak: true);
    $pdf = $this->actingAs($this->l, 'lulusan')->get(route('buku.pdf', 2026));
    $pdf->assertOk()->assertHeader('content-type', 'application/pdf');

    $isi = $pdf->getContent();
    expect(preg_match_all('/\/Type\s*\/Page[^s]/', $isi))->toBe(count($b['halaman']))
        ->and($isi)->toMatch('/MediaBox \[0 0 595\.2\d* 841\.8\d*\]/');   // 210 × 297 mm
});

it('menghormati pilihan alumni menyembunyikan tanggal lahir', function () {
    $this->actingAs($this->l, 'lulusan')->post(route('lulusan.privasi'), ['tampilkan_tgl_lahir' => '0'])->assertRedirect();
    $kartu = app(BukuAlumniService::class)->kartu($this->l->fresh());
    expect($kartu['lahir'])->toBe($this->l->tempat_lahir)->not->toContain('2002');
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
    $ners = Lulusan::whereHas('prodi', fn ($q) => $q->where('wajib_sumpah', true))->count();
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
