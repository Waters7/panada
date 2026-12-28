<?php

use App\Enums\TahapIjazah;
use App\Livewire\Admin\Tracer;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Pengingat;
use App\Models\TracerImport;
use App\Models\TracerJawaban;
use App\Services\Kontak;
use App\Services\RekapTracer;
use App\Services\RekapTracerExcel;
use App\Services\TracerImporter;
use App\Services\TracerMatcher;
use App\Support\Normalisasi;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create([
        'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI',
        'tanggal_lulus' => '2026-09-15', 'tanggal_ijazah' => '2026-10-20',
    ]);
    imporContoh();
    // rekap_harapan.json: hanya baris normal (baris "Anomali …" di fixture bukan lulusan sebenarnya).
    Lulusan::where('nama', 'like', 'Anomali%')->delete();
    $this->tracer = petugas('admin_tracer');
});

function imporTracer($test): TracerImport
{
    return app(TracerImporter::class)->impor(base_path('tests/fixtures/tracer_contoh.xls'), 'Tracer_Poltekkes__09-12-2026.xls', $test->tracer);
}

it('mengimpor ekspor tracer HTML dan menyimpan seluruh 50 kolom', function () {
    $i = imporTracer($this);
    expect($i->jumlah_baris)->toBe(34)
        ->and($i->cakupan_per->toDateString())->toBe('2026-12-09')
        ->and($i->jawaban()->count())->toBe(34);

    $j = TracerJawaban::where('nim_mentah', '711490125001.0')->first();
    expect($j->cara_cocok)->toBe('nim_bersih')
        ->and($j->lulusan->nim)->toBe('711490125001')
        ->and(count($j->data))->toBe(50);
});

it('menghasilkan rekap yang sama dengan rekap_harapan.json', function () {
    imporTracer($this);
    $rekap = app(RekapTracer::class)->hitung(2026);
    $harapan = json_decode(file_get_contents(base_path('tests/fixtures/rekap_harapan.json')), true);

    foreach ($harapan['baris'] as $h) {
        $b = collect($rekap['baris'])->first(fn ($b) => $b['jurusan'] === $h['jurusan'] && $b['prodi'] === $h['prodi']);
        expect($b)->not->toBeNull();
        foreach ($h as $k => $v) {
            expect($b[$k])->toBe($v, "{$h['jurusan']} {$h['prodi']} kolom {$k}");
        }
    }
});

it('mengecualikan masa tunggu negatif dan mencatatnya', function () {
    imporTracer($this);
    // Kerja pertama sebelum tanggal lulus 15 September 2026.
    TracerJawaban::where('nim_mentah', '714840123005')->update(['tgl_kerja_pertama' => '2026-08-01']);

    $rekap = app(RekapTracer::class)->hitung(2026);
    $farmasi = collect($rekap['baris'])->firstWhere('jurusan', 'FARMASI');
    expect($farmasi['fasy_ya'])->toBe(2)
        ->and($farmasi['tunggu_lt3'])->toBe(0)
        ->and($farmasi['tunggu_3_6'])->toBe(1)
        ->and($farmasi['tunggu_dikecualikan'])->toBe(1);
    expect(implode(' ', $rekap['catatan']))->toContain('1 dari 8 pekerja fasyankes dikecualikan karena tanggal kerja mendahului tanggal lulus');
    expect(RekapTracer::kelompokTunggu(new DateTime('2026-09-15'), new DateTime('2026-09-14')))->toBe('tunggu_dikecualikan');
});

it('tidak menghitung kecocokan lewat nama sampai dikonfirmasi', function () {
    $i = imporTracer($this);
    // Akun dengan NIM salah ketik tetapi nama + prodi + tahun sama.
    $j = TracerJawaban::where('nim_mentah', '711430122003')->first();
    $j->update(['lulusan_id' => null, 'cara_cocok' => null]);
    $hasil = app(TracerMatcher::class)->cocokkan(['NIM' => '7114301229999', 'Nama Lengkap' => 'YOHANA NATALIA PANGEMANAN', 'Asal Program Studi' => '(D4) Keperawatan', 'Tanggal Lulus' => '2026-09-15']);
    expect($hasil['cara'])->toBe('nama')->and($hasil['perlu_konfirmasi'])->toBeTrue();
    $j->update(['lulusan_id' => $hasil['lulusan']->id, 'cara_cocok' => 'nama', 'perlu_konfirmasi' => true]);

    $d4 = fn () => collect(app(RekapTracer::class)->hitung(2026)['baris'])->first(fn ($b) => $b['jurusan'] === 'KEPERAWATAN' && $b['prodi'] === 'D4');
    expect($d4()['isi_ya'])->toBe(5);

    Livewire\Livewire::actingAs($this->tracer)->test(Tracer::class)
        ->set('tab', 'konfirmasi')->assertSee('YOHANA NATALIA PANGEMANAN')
        ->call('konfirmasi', $j->id, true);
    expect($d4()['isi_ya'])->toBe(6);
});

it('mengelompokkan jawaban yang belum cocok per tahun angkatan dari digit ke-8 dan 9 NIM', function () {
    expect(Normalisasi::angkatan('711430122003.0'))->toBe(2022)
        ->and(Normalisasi::angkatan('71143011900312'))->toBeNull()
        ->and(Normalisasi::angkatan('711430199003'))->toBeNull()
        ->and(Normalisasi::angkatan(null))->toBeNull();

    $i = imporTracer($this);
    $i->jawaban()->whereNull('lulusan_id')->delete();
    foreach (['711430119001' => 'Contoh Satu', '711430122901' => 'Contoh Dua', '123' => 'Contoh Tiga'] as $nim => $nama) {
        $j = $i->jawaban()->first()->replicate();
        $j->fill(['nim_mentah' => (string) $nim, 'nama_mentah' => $nama, 'lulusan_id' => null, 'cara_cocok' => null, 'ada_jawaban' => true])->save();
    }

    Livewire\Livewire::actingAs($this->tracer)->test(Tracer::class)->set('tab', 'konfirmasi')
        ->assertSee('Jawaban belum cocok · 3')
        ->assertSeeInOrder(['Angkatan 2022', 'Angkatan 2019', 'NIM tidak sesuai format'])
        ->assertDontSee('Contoh Satu')
        ->call('bukaAngkatan', '2019')->assertSee('Contoh Satu')->assertDontSee('Contoh Dua')
        ->call('bukaAngkatan', 'lain')->assertSee('Contoh Tiga')->assertDontSee('Contoh Satu')
        ->call('bukaAngkatan', 'lain')->assertDontSee('Contoh Tiga');
});

it('menampilkan kapan data tracer diperbarui dan pengisi baru sejak impor sebelumnya', function () {
    $this->travelTo('2026-12-10 08:15:00');
    $lama = imporTracer($this);
    $buka = fn () => Livewire\Livewire::actingAs($this->tracer)->test(Tracer::class);
    $buka()->assertSee('Diperbarui 10 Desember 2026 pukul 08.15 WITA')->assertViewHas('isiLama', null);

    // Dua lulusan belum tercatat mengisi pada impor lama, lalu sudah mengisi pada impor baru.
    $lama->jawaban()->terhitung()->where('ada_jawaban', true)->whereNotNull('lulusan_id')->limit(2)->update(['ada_jawaban' => false]);
    $this->travelTo('2026-12-28 22:10:00');
    $baru = app(TracerImporter::class)->impor(base_path('tests/fixtures/tracer_contoh.xls'), 'Tracer_Poltekkes__28-12-2026.xls', $this->tracer);
    expect($baru->sebelumnya()->is($lama))->toBeTrue()->and($lama->sebelumnya())->toBeNull();
    $buka()->assertSee('Diperbarui 28 Desember 2026 pukul 22.10 WITA')->assertSee('Pengisi baru sejak 09/12/2026')->assertSee('+2')->assertSee('28/12/2026');
});

it('mengunduh rekap .xlsx sesuai format dengan rumus hidup dan sheet belum mengisi', function () {
    imporTracer($this);
    $rt = app(RekapTracer::class);
    $buku = app(RekapTracerExcel::class)->buat($rt->hitung(2026), $rt->belumMengisi(2026));
    $s = $buku->getSheetByName('REKAPAN');

    expect($s->getCell('B3')->getValue())->toBe('LULUSAN TAHUN 2026')
        ->and($s->getCell('D8')->getValue())->toBe(6)       // NERS
        ->and($s->getCell('E9')->getValue())->toBe(6)       // D4 Keperawatan mengisi
        ->and($s->getCell('F8')->getValue())->toBe('=D8-E8')
        ->and($s->getCell('D23')->getValue())->toBe('=SUM(D8:D22)')
        ->and($s->getCell('E26')->getValue())->toBe('=IFERROR(E24/E23,"n.a.")')
        ->and(in_array('B1:O2', $s->getMergeCells()))->toBeTrue()
        ->and($s->getCell('F8')->getCalculatedValue())->toBe(1)
        ->and($s->getCell('B28')->getValue())->toBe('Cakupan per 9 Desember 2026.');

    $d = $buku->getSheetByName('BELUM MENGISI');
    expect($d->getCell('A1')->getValue())->toBe('No')
        ->and($d->getHighestRow() - 1)->toBe($rt->belumMengisi(2026)->count());

    Livewire\Livewire::actingAs($this->tracer)->test(Tracer::class)
        ->call('unduh')->assertFileDownloaded('rekap-tracer-2026-per-09-12-2026.xlsx');
});

it('mengunduh daftar belum mengisi .xlsx sesuai saringan', function () {
    imporTracer($this);
    $l = Lulusan::where('nim', '711490125004')->first();
    $l->update(['email' => 'nadya@example.com', 'no_wa' => '6281234567890']);
    $t = Livewire\Livewire::actingAs($this->tracer)->test(Tracer::class)->set('tab', 'belum')->assertSee('Unduh Excel');
    $t->call('unduhBelum')->assertFileDownloaded('belum-mengisi-tracer-2026-per-09-12-2026.xlsx');

    $baca = function ($t) {
        $berkas = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($berkas, base64_decode($t->effects['download']['content']));
        $isi = IOFactory::load($berkas)->getActiveSheet()->toArray();
        unlink($berkas);

        return $isi;
    };
    $semua = $baca($t);
    expect($semua)->toHaveCount(app(RekapTracer::class)->belumMengisi(2026)->count() + 1)->and($semua[0][3])->toBe('NIM');

    $isi = $baca($t->set('cari', '711490125004')->assertSee('sesuai saringan')->call('unduhBelum'));
    expect($isi)->toHaveCount(2)->and($isi[1][3])->toBe('711490125004')->and($isi[1][5])->toBe('Tahap II · 2026')
        ->and($isi[1][6])->toBe('nadya@example.com')->and($isi[1][7])->toBe('6281234567890');
});

it('menandai kontak tidak valid dan mengantrekan pengingat email', function () {
    imporTracer($this);
    $belum = app(RekapTracer::class)->belumMengisi(2026);
    expect($belum->pluck('lulusan.nim'))->toContain('711490125004')->not->toContain('711490125001');

    // Kontak dari akun tracer: alumni3@gamil.com bukan "belum mengisi" (sudah isi), jadi cek langsung.
    expect(Kontak::emailValid('alumni3@gamil.com'))->toBeFalse()
        ->and(Kontak::waValid('0812 abc'))->toBeFalse()
        ->and(Kontak::wa('0812-0252-0161'))->toBe('6281202520161');

    $l = Lulusan::where('nim', '711490125004')->first();
    $l->update(['email' => 'nadya@example.com', 'no_wa' => '6281234567890']);

    Mail::fake();
    // Tombol massal disembunyikan dulu; tabel tetap menampilkan email, nomor HP, dan tombol wa.me, dengan saringan.
    $t = Livewire\Livewire::actingAs($this->tracer)->test(Tracer::class)
        ->set('tab', 'belum')
        ->assertSee('https://wa.me/6281234567890', false)
        ->assertSee('nadya@example.com')->assertDontSee('Kirim email massal')
        ->set('kontak', 'tanpa')->assertDontSee('nadya@example.com')
        ->set('kontak', 'wa')->set('cari', 'nadya')->assertSee('6281234567890');
    $t->call('kirimMassal', 'email')->assertNotFound();

    config(['panada.tracer.kirim_massal' => true]);
    Livewire\Livewire::actingAs($this->tracer)->test(Tracer::class)
        ->set('tab', 'belum')->assertSee('Kirim email massal')
        ->call('kirimMassal', 'email');

    expect(Pengingat::where('lulusan_id', $l->id)->where('kanal', 'email')->value('status'))->toBe('terkirim');
});

it('membatasi admin tracer hanya ke modul tracer', function () {
    $this->actingAs($this->tracer)->get(route('admin.tracer'))->assertOk();
    $this->get(route('admin.dasbor'))->assertRedirect(route('admin.tracer'));
    $this->get(route('admin.status'))->assertForbidden();
    $this->get(route('admin.perbaikan'))->assertForbidden();

    $this->actingAs(petugas('admin_jurusan', 'Keperawatan'))->get(route('admin.tracer'))->assertForbidden();
});

it('menampilkan status tracer ke alumni dan menerima pembaruan kontak', function () {
    imporTracer($this);
    $sudah = Lulusan::where('nim', '711490125005')->first();
    $belum = Lulusan::where('nim', '711490125004')->first();
    foreach ([$sudah, $belum] as $l) {
        $l->forceFill(['tahap' => TahapIjazah::DikirimLulusan])->save();
    }

    $this->actingAs($sudah->fresh(), 'lulusan')->get(route('lulusan.draft'))->assertSee('Sudah mengisi');
    $this->actingAs($belum->fresh(), 'lulusan')->get(route('lulusan.draft'))->assertSee('Belum mengisi')->assertSee('Isi Tracer Study');

    $this->post(route('lulusan.kontak'), ['email' => 'nadya@gamil.com', 'no_wa' => '081234567890'])->assertSessionHasErrors('email');
    $this->post(route('lulusan.kontak'), ['email' => 'nadya@gmail.com', 'no_wa' => '0812 3456 7890'])->assertSessionHasNoErrors();
    expect($belum->fresh()->no_wa)->toBe('6281234567890');
});
