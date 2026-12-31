<?php

use App\Livewire\Admin\DataAlumni;
use App\Livewire\Admin\TracerKiriman as HalamanKiriman;
use App\Livewire\Admin\TracerManual as Halaman;
use App\Livewire\IsiTracer;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Pengaturan;
use App\Models\Prodi;
use App\Models\TracerJawaban;
use App\Models\TracerKiriman;
use App\Models\TracerManual;
use App\Services\RekapTracer;
use App\Services\TracerImporter;
use App\Services\TracerManualExcel;
use App\Support\PilihanTracer;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

const KERJA = [
    'lanjut_studi' => 'tidak', 'bekerja' => 'ya', 'jenis_tempat_kerja' => 'Pemerintah (Puskesmas, RSUD, dll.)', 'sesuai_profesi' => 'ya',
    'bidang' => 'Pelayanan Kesehatan', 'jabatan' => 'Perawat & Pelaksana', 'instansi' => 'RSUD <Contoh>', 'provinsi' => 'SULAWESI UTARA',
    'tgl_kerja_pertama' => '2026-10-05', 'status_kepegawaian' => 'Kontrak BLU / BLUD',
];

beforeEach(function () {
    $this->travelTo('2026-12-20 10:00:00');
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create([
        'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI',
        'tanggal_lulus' => '2026-09-15', 'tanggal_ijazah' => '2026-10-20',
    ]);
    imporContoh();
    $this->tracer = petugas('admin_tracer');
    $this->impor = app(TracerImporter::class)->impor(base_path('tests/fixtures/tracer_contoh.xls'), 'Tracer_Poltekkes__09-12-2026.xls', $this->tracer);
    $this->belum = app(RekapTracer::class)->belumMengisi(2026)->pluck('lulusan');
    $this->l = $this->belum->first();
    $this->actingAs($this->tracer);
});

function isiManual(Lulusan $l, array $isi)
{
    return isiForm(['nim' => $l->nim, ...$isi]);
}

function isiForm(array $isi)
{
    $t = Livewire::test(Halaman::class);
    foreach ($isi as $k => $v) {
        $t->set("form.{$k}", $v);
    }

    return $t->call('simpan');
}

it('menyimpan jawaban bekerja dan langsung ikut rekap', function () {
    $sebelum = app(RekapTracer::class)->hitung(2026)['total'];
    isiManual($this->l, KERJA)->assertHasNoErrors()->assertSee('disimpan')->assertSet('form.nim', '');

    $m = TracerManual::sole();
    expect($m->lulusan_id)->toBe($this->l->id)->and($m->bekerja)->toBeTrue()->and($m->sesuai_profesi)->toBeTrue()
        ->and($m->negara)->toBeNull()->and($m->user_id)->toBe($this->tracer->id);

    $r = app(RekapTracer::class)->hitung(2026);
    expect($r['total']['isi_ya'])->toBe($sebelum['isi_ya'] + 1)
        ->and($r['total']['fasy_ya'])->toBe($sebelum['fasy_ya'] + 1)
        ->and($r['total']['tunggu_lt3'])->toBe($sebelum['tunggu_lt3'] + 1)
        ->and(implode(' ', $r['catatan']))->toContain('1 jawaban diisikan petugas')
        ->and(app(RekapTracer::class)->belumMengisi(2026)->pluck('lulusan.id'))->not->toContain($this->l->id);

    Livewire::test(DataAlumni::class)->set('tahun', 2026)->set('tracer', 'sudah')->assertSee($this->l->nama);
});

it('mewajibkan kolom sesuai jawaban dan menolak pilihan di luar daftar', function () {
    isiManual($this->l, [])->assertHasErrors(['form.lanjut_studi', 'form.bekerja']);
    isiManual($this->l, ['lanjut_studi' => 'ya', 'bekerja' => 'tidak'])->assertHasErrors('form.alasan_tidak_bekerja');
    isiManual($this->l, ['lanjut_studi' => 'tidak', 'bekerja' => 'tidak', 'alasan_tidak_bekerja' => 'Melanjutkan studi'])->assertHasErrors('form.alasan_tidak_bekerja');
    isiManual($this->l, ['lanjut_studi' => 'tidak', 'bekerja' => 'ya'])->assertHasErrors([
        'form.jenis_tempat_kerja', 'form.sesuai_profesi', 'form.bidang', 'form.jabatan', 'form.instansi', 'form.provinsi', 'form.tgl_kerja_pertama', 'form.status_kepegawaian',
    ]);
    isiManual($this->l, [...KERJA, 'bidang' => 'Perdagangan dan Jasa', 'jabatan' => '12345', 'tgl_kerja_pertama' => '2026-12-21'])
        ->assertHasErrors(['form.bidang', 'form.jabatan', 'form.tgl_kerja_pertama']);
    isiManual($this->l, [...KERJA, 'jenis_tempat_kerja' => PilihanTracer::LUAR_NEGERI])->assertHasErrors('form.negara');
    expect(TracerManual::count())->toBe(0);
});

it('mengosongkan kolom yang tidak berlaku saat jawaban diubah', function () {
    isiManual($this->l, KERJA);
    $t = Livewire::test(Halaman::class)->set('form.nim', $this->l->nim)->assertSet('terkunci', true)->assertSet('form.instansi', 'RSUD <Contoh>')->assertSet('form.tgl_kerja_pertama', '2026-10-05')
        ->set('form.sesuai_profesi', 'tidak')->assertSet('form.bidang', '')
        ->set('form.bekerja', 'tidak')->set('form.alasan_tidak_bekerja', 'STR belum terbit')->call('simpan')->assertHasNoErrors();

    $m = TracerManual::sole();
    expect($m->bekerja)->toBeFalse()->and($m->instansi)->toBeNull()->and($m->sesuai_profesi)->toBeNull()->and($m->tgl_kerja_pertama)->toBeNull();
    $t->call('hapus', $m->id);
    expect(TracerManual::count())->toBe(0);
});

it('menolak alumni yang sudah mengisi sendiri dan mendahulukan jawaban ekspor', function () {
    $sudah = TracerJawaban::terhitung()->where('ada_jawaban', true)->firstOrFail();
    isiManual($sudah->lulusan, KERJA)->assertHasErrors('form.nim');
    expect(TracerManual::count())->toBe(0);

    // Diisikan manual dulu, lalu alumninya mengisi sendiri.
    isiManual($this->l, KERJA);
    $this->impor->jawaban()->create(['lulusan_id' => $this->l->id, 'cara_cocok' => 'nim', 'ada_jawaban' => true, 'bekerja' => false, 'data' => []]);
    $j = app(RekapTracer::class)->jawaban($this->impor, app(RekapTracer::class)->lulusan(2026))->get($this->l->id);
    expect($j->exists)->toBeTrue()->and($j->bekerja)->toBeFalse();
    Livewire::test(Halaman::class)->set('tahun', 2026)->assertSee('tidak ikut diunduh')->call('unduh')->assertHasErrors('unduh');
});

it('tidak menambah isian baru ke cakupan lama', function () {
    isiManual($this->l, KERJA);
    $baru = $this->impor->replicate()->fill(['cakupan_per' => '2026-12-28']);
    $baru->save();
    $rekap = app(RekapTracer::class);
    $lulusan = $rekap->lulusan(2026);
    expect($rekap->jawaban($this->impor, $lulusan)->get($this->l->id)?->ada_jawaban)->not->toBeTrue()
        ->and($rekap->jawaban($baru, $lulusan)->get($this->l->id)?->ada_jawaban)->toBeTrue();
});

it('menerima lulusan 2025 yang tidak ada di data lulusan PANADA', function () {
    $orang = ['nim' => '711430121999', 'nama' => 'Contoh Alumni Lama', 'kode_prodi' => '14301', ...KERJA, 'tgl_kerja_pertama' => '2025-11-03'];
    Livewire::test(Halaman::class)->assertSet('tahun', 2025);
    isiForm(['nim' => '711430121999', ...KERJA])->assertHasErrors(['form.nama', 'form.kode_prodi']);
    isiForm($orang)->assertHasNoErrors()->assertSet('tahun', 2025);
    $m = TracerManual::sole();
    expect($m->tahun_lulus)->toBe(2025)->and($m->lulusan_id)->toBeNull()->and(Lulusan::where('nim', $m->nim)->exists())->toBeFalse();

    // NIM yang sama membuka isian lama, bukan membuat baris kedua.
    Livewire::test(Halaman::class)->set('form.nim', '711430121999')->assertSet('ubahId', $m->id)->assertSet('form.nama', 'Contoh Alumni Lama')
        ->set('form.jabatan', 'Kepala Ruangan')->call('simpan')->assertHasNoErrors();
    expect(TracerManual::sole()->jabatan)->toBe('Kepala Ruangan');

    // Alumni di luar PANADA yang sudah mengisi sendiri (ekspor menulis NIM dengan ".0").
    $this->impor->jawaban()->create(['nim_mentah' => '711430121888.0', 'ada_jawaban' => true, 'data' => []]);
    isiForm([...$orang, 'nim' => '711430121888'])->assertHasErrors('form.nim');
    expect(TracerManual::count())->toBe(1);
});

it('mengunduh templat resmi yang sudah terisi', function () {
    isiManual($this->l, KERJA);
    isiManual($this->belum[1], ['lanjut_studi' => 'ya', 'bekerja' => 'tidak', 'alasan_tidak_bekerja' => 'Melanjutkan studi']);
    Livewire::test(Halaman::class)->set('tahun', 2026)->call('unduh')->assertFileDownloaded('tracer-manual-lulusan-2026-20-12-2026.xlsx');

    $tmp = tempnam(sys_get_temp_dir(), 'uji');
    file_put_contents($tmp, app(TracerManualExcel::class)->buat(TracerManual::orderBy('id')->get(), $this->tracer));
    $buku = IOFactory::createReader('Xlsx')->setReadDataOnly(true)->load($tmp);
    unlink($tmp);
    expect($buku->getSheetByName('Mulai di Sini')->getCell('C5')->getValue())->toBe('Poltekkes Kemenkes Manado');

    $s = $buku->getSheetByName('Isian');
    $nilai = fn (string $sel) => (string) $s->getCell($sel)->getValue();
    expect($nilai('C8'))->toBe($this->l->nim)
        ->and($nilai('D8'))->toBe($this->l->nama)
        ->and($nilai('E8'))->toBe(PilihanTracer::PRODI[$this->l->prodi->kode_prodi])
        ->and($nilai('G8'))->toBe('Ya')->and($nilai('H8'))->toBe('')
        ->and($nilai('L8'))->toBe('Perawat & Pelaksana')->and($nilai('M8'))->toBe('RSUD <Contoh>')
        ->and($nilai('P8'))->toBe('46300')
        ->and($nilai('G9'))->toBe('Tidak')->and($nilai('H9'))->toBe('Melanjutkan studi')->and($nilai('I9'))->toBe('')
        ->and($nilai('C10'))->toBe('')
        ->and($nilai('A8'))->toStartWith('=IFERROR(');
});

it('memakai daftar pilihan yang sama dengan templat', function () {
    $s = IOFactory::createReader('Xlsx')->setReadDataOnly(true)->setLoadSheetsOnly('Pilihan')->load(base_path('templates/tracer_manual_template.xlsx'))->getSheetByName('Pilihan');
    $kolom = fn (string $k) => collect($s->rangeToArray("{$k}2:{$k}518"))->flatten()->filter()->values()->all();
    expect($kolom('I'))->toBe(PilihanTracer::JENIS)->and($kolom('J'))->toBe(PilihanTracer::BIDANG_KESEHATAN)->and($kolom('K'))->toBe(PilihanTracer::BIDANG_LAIN)
        ->and($kolom('L'))->toBe(PilihanTracer::PROVINSI)->and($kolom('M'))->toBe(PilihanTracer::NEGARA)->and($kolom('N'))->toBe(PilihanTracer::KEPEGAWAIAN)
        ->and(array_diff(PilihanTracer::PRODI, $kolom('E')))->toBe([])
        ->and(Prodi::pluck('kode_prodi')->diff(array_keys(PilihanTracer::PRODI))->all())->toBe([]);
});

it('hanya untuk petugas tracer', function () {
    $this->get(route('admin.tracer.manual', ['lulusan' => $this->l->id]))->assertOk()->assertSee($this->l->nama);
    $this->get(route('admin.tracer', ['tab' => 'belum']))->assertOk()->assertSee('Isi manual');
    $this->actingAs(petugas('admin_jurusan', 'Gizi'))->get(route('admin.tracer.manual'))->assertForbidden();
});

function isiPublik(array $isi, bool $benar = true)
{
    $t = Livewire::test(IsiTracer::class);
    foreach ($isi as $k => $v) {
        $t->set("form.{$k}", $v);
    }

    return $t->set('benar', $benar)->call('kirim');
}

it('menerima isian lulusan 2025 tanpa login, termasuk duplikat, terpisah dari isian petugas', function () {
    auth()->logout();
    $this->get('/isi-tracer')->assertOk()->assertSee('Tracer study lulusan 2025');
    $orang = ['nim' => '711430121777', 'nama' => 'Contoh Tanpa Login', 'kode_prodi' => '14301', ...KERJA];

    isiPublik($orang, false)->assertHasErrors('benar');
    isiPublik(['nim' => '711430121777'])->assertHasErrors(['form.nama', 'form.kode_prodi', 'form.lanjut_studi', 'form.bekerja']);
    expect(TracerKiriman::count())->toBe(0);

    isiPublik($orang)->assertHasNoErrors()->assertSet('terkirim', true)->assertSet('form.nim', '')->assertDontSee('Contoh Tanpa Login');
    $this->travel(5)->minutes();
    isiPublik([...$orang, 'jabatan' => 'Kepala Ruangan'])->assertHasNoErrors()->assertSet('terkirim', true);
    // Sudah mengisi di SI-Poltekkes: tetap diterima, tetapi tidak ikut diunduh.
    $this->impor->jawaban()->create(['nim_mentah' => '711430121888.0', 'ada_jawaban' => true, 'data' => []]);
    isiPublik([...$orang, 'nim' => '711430121888', 'nama' => 'Contoh Sudah Portal'])->assertHasNoErrors();
    expect(TracerKiriman::count())->toBe(3)->and(TracerManual::count())->toBe(0);

    $this->actingAs($this->tracer)->get(route('admin.tracer.kiriman'))->assertOk()
        ->assertSee('3 kiriman dari 2 NIM')->assertSee('Duplikat, 2 kiriman')->assertSee('Sudah di SI-Poltekkes')->assertSee('Unduh templat terisi (1)');
    $h = Livewire::test(HalamanKiriman::class);
    $status = $h->viewData('daftar')->mapWithKeys(fn ($b) => [$b['k']->nama.'/'.$b['k']->jabatan => $b['status']]);
    expect($status->all())->toEqual(['Contoh Sudah Portal/Perawat & Pelaksana' => 'portal', 'Contoh Tanpa Login/Kepala Ruangan' => 'dipakai', 'Contoh Tanpa Login/Perawat & Pelaksana' => 'lama']);
    $h->call('unduh')->assertFileDownloaded('tracer-kiriman-20-12-2026.xlsx');

    // Menghapus kiriman terbaru membuat kiriman sebelumnya dipakai.
    $h->call('hapus', TracerKiriman::where('jabatan', 'Kepala Ruangan')->value('id'));
    expect(Livewire::test(HalamanKiriman::class)->viewData('daftar')->firstWhere('status', 'dipakai')['k']->jabatan)->toBe('Perawat & Pelaksana');
    $this->actingAs(petugas('admin_jurusan', 'Gizi'))->get(route('admin.tracer.kiriman'))->assertForbidden();
});

it('menolak kiriman umum yang tidak semestinya', function () {
    $orang = ['nim' => '711430121666', 'nama' => 'Contoh', 'kode_prodi' => '14301', ...KERJA];
    auth()->logout();
    isiPublik([...$orang, 'nim' => $this->l->nim])->assertHasErrors('form.nim')->assertDontSee($this->l->nama);
    Livewire::test(IsiTracer::class)->set('situs', 'http://bot')->call('kirim')->assertSet('terkirim', true);

    $this->actingAs($this->tracer);
    Livewire::test(HalamanKiriman::class)->call('ubahStatus');
    auth()->logout();
    $this->get('/isi-tracer')->assertOk()->assertSee('Pengisian sudah ditutup');
    isiPublik($orang);
    Pengaturan::simpan(TracerKiriman::KUNCI_TUTUP, null, $this->tracer->id);
    foreach (range(1, 40) as $i) {
        RateLimiter::hit('isi-tracer:127.0.0.1', 600);
    }
    isiPublik($orang)->assertHasErrors('kirim');
    expect(TracerKiriman::count())->toBe(0);
});
