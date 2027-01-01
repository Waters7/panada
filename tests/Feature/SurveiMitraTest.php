<?php

use App\Livewire\Admin\SurveiMitra as Halaman;
use App\Models\Pengaturan;
use App\Models\Prodi;
use App\Models\SurveiMitra;
use App\Support\Qr;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    $this->ners = Prodi::whereHas('jurusan', fn ($q) => $q->where('nama', 'Keperawatan'))->first();
    $this->gizi = Prodi::whereHas('jurusan', fn ($q) => $q->where('nama', 'Gizi'))->first();
});

function isianSurvei(array $ubah = []): array
{
    return array_replace([
        'kunci' => (string) Str::uuid(), 'kategori' => 'lulusan', 'institusi' => 'Sakura Care Home (fiktif)', 'bahasa' => 'id', 'negara' => 'Jepang',
        'jabatan' => 'Manager', 'prodi' => 'beberapa', 'periode' => '2026', 'jumlah_dinilai' => 3,
        'skor' => array_fill(1, 12, '4'), 'bersedia' => 'ya',
    ], $ubah);
}

function bukaSurvei(): void
{
    Pengaturan::simpan(SurveiMitra::KUNCI_BUKA, '1');
}

it('menutup formulir sampai pengelola membukanya', function () {
    $this->get(route('survei-mitra', ['bahasa' => 'id']))->assertOk()->assertSee('Survei belum dibuka')->assertDontSee('Kirim jawaban');
    $this->post(route('survei-mitra.kirim'), isianSurvei())->assertSessionHasErrors('tutup');
    expect(SurveiMitra::count())->toBe(0);

    Livewire::actingAs(petugas('pimpinan'))->test(Halaman::class)->assertDontSee('Buka survei')->call('ubahStatus')->assertForbidden();
    $u = petugas('admin_direktorat');
    $this->actingAs($u)->get(route('survei-mitra', ['bahasa' => 'id']))->assertSee('Pratinjau petugas');
    Livewire::actingAs($u)->test(Halaman::class)->call('ubahStatus')->assertSee('Dibuka');
    auth('web')->logout();
    $this->get(route('survei-mitra'))->assertOk()->assertSee('Submit response');
});

it('menyimpan jawaban instansi tanpa akun dan tanpa kiriman ganda', function () {
    bukaSurvei();
    $isi = isianSurvei(['prodi' => $this->ners->id, 'institusi' => '  Sakura   Care  ', 'skor' => array_replace(array_fill(1, 12, '5'), [3 => '1'])]);
    $this->post(route('survei-mitra.kirim'), $isi)->assertSessionHasNoErrors()->assertRedirect(route('survei-mitra', ['bahasa' => 'id']));
    $this->get(route('survei-mitra', ['bahasa' => 'id']))->assertSee('Terima kasih atas partisipasi Anda');
    $this->post(route('survei-mitra.kirim'), $isi)->assertSessionHasNoErrors();

    $s = SurveiMitra::sole();
    expect($s->institusi)->toBe('Sakura Care')->and($s->prodi_id)->toBe($this->ners->id)
        ->and($s->skor[1])->toBe(5)->and($s->skor[3])->toBe(1)->and($s->skor)->toHaveCount(12);

    // Jebakan bot tidak menyimpan apa pun.
    $this->post(route('survei-mitra.kirim'), isianSurvei(['situs' => 'x']))->assertRedirect();
    expect(SurveiMitra::count())->toBe(1);
});

it('menolak isian yang kurang atau di luar skala', function () {
    bukaSurvei();
    $this->post(route('survei-mitra.kirim'), [])->assertSessionHasErrors(['kunci', 'kategori', 'institusi', 'negara', 'jabatan', 'prodi', 'periode', 'jumlah_dinilai', 'skor.1', 'skor.12', 'bersedia'])
        ->assertSessionDoesntHaveErrors(['responden', 'email', 'saran']);
    $this->post(route('survei-mitra.kirim'), isianSurvei(['skor' => array_replace(array_fill(1, 12, '4'), [2 => '6', 3 => 'na', 4 => '0']), 'prodi' => 99999, 'email' => 'salah']))
        ->assertSessionHasErrors(['skor.2', 'skor.3', 'skor.4', 'prodi', 'email']);
    expect(SurveiMitra::count())->toBe(0);
});

it('menghitung indeks sesuai panduan: skor kosong dikeluarkan dan butir 12 terpisah', function () {
    // Contoh instrumen: 10 jawaban valid berjumlah 45 → 90%.
    $skor = [1 => 5, 2 => 5, 3 => 5, 4 => 5, 5 => 5, 6 => 4, 7 => 4, 8 => 4, 9 => 4, 10 => 4, 11 => null, 12 => 1];
    $r = SurveiMitra::rekap(collect([new SurveiMitra(['skor' => $skor])]));
    expect($r['ik'])->toMatchArray(['valid' => 10, 'jumlah' => 45, 'indeks' => 90.0])
        ->and($r['keseluruhan'])->toMatchArray(['valid' => 1, 'indeks' => 20.0]);

    $kosong = SurveiMitra::rekap(collect([new SurveiMitra(['skor' => array_fill(1, 12, null)])]));
    expect($kosong['ik']['indeks'])->toBeNull()->and(SurveiMitra::persen(null))->toBe('–');
});

it('membatasi hasil per jurusan, merekap, dan mengekspor teks publik dengan aman', function () {
    bukaSurvei();
    foreach ([['prodi' => $this->ners->id, 'institusi' => '=1+1'], ['prodi' => $this->gizi->id, 'bahasa' => 'ja', 'negara' => '日本', 'kategori' => 'magang'], ['negara' => 'Qatar']] as $x) {
        $this->post(route('survei-mitra.kirim'), isianSurvei($x))->assertSessionHasNoErrors();
    }

    Livewire::actingAs(petugas('admin_jurusan', 'Gizi'))->test(Halaman::class)
        ->assertViewHas('jawaban', fn ($j) => $j->pluck('prodi_id')->all() === [$this->gizi->id])
        ->assertDontSee('Hapus jawaban')->call('hapus', SurveiMitra::first()->id)->assertForbidden();
    Livewire::actingAs(petugas('admin_tracer'))->test(Halaman::class)->assertViewHas('ringkas', fn ($r) => $r['n'] === 3);

    $c = Livewire::actingAs(petugas('admin_direktorat'))->test(Halaman::class)
        ->assertViewHas('rekap', fn ($r) => $r->pluck('n')->sort()->values()->all() === [1, 2])   // 日本 dan Jepang satu grup
        ->set('kategori', 'magang')->assertViewHas('ringkas', fn ($r) => $r['n'] === 1)
        ->set('kategori', '')->call('ekspor')->assertFileDownloaded();

    $f = tempnam(sys_get_temp_dir(), 'svm');
    file_put_contents($f, base64_decode($c->effects['download']['content']));
    $buku = IOFactory::createReader('Xlsx')->load($f);
    unlink($f);
    $kolom = $buku->getSheetByName('Jawaban')->rangeToArray('C2:C4', null, false);
    expect(collect($kolom)->flatten())->toContain('=1+1')
        ->and(collect($buku->getSheetByName('Jawaban')->getCellCollection()->getCoordinates())->filter(fn ($k) => $buku->getSheetByName('Jawaban')->getCell($k)->getDataType() === DataType::TYPE_FORMULA))->toBeEmpty()
        ->and((float) $buku->getSheetByName('Ringkasan')->getCell('B7')->getValue())->toBe(80.0);

    $c->call('hapus', SurveiMitra::first()->id);
    expect(SurveiMitra::count())->toBe(2);
});

it('menampilkan formulir dalam bahasa Indonesia, Inggris, dan Jepang dengan bawaan Inggris', function () {
    bukaSurvei();
    foreach (['id' => ['Kepuasan secara keseluruhan', 'Kirim jawaban'], 'en' => ['Overall satisfaction', 'Submit response'], 'ja' => ['総合的な満足度', '回答を送信']] as $b => $teks) {
        $this->get(route('survei-mitra', ['bahasa' => $b]))->assertOk()->assertSee($teks)->assertSee('lang="'.$b.'"', false)->assertDontSee('survei.')
            ->assertDontSee('N/A')->assertSeeInOrder(array_map(fn ($s) => 'name="skor[1]" value="'.$s.'"', range(1, 5)), false);
    }
    $this->get(route('survei-mitra'), ['Accept-Language' => 'id'])->assertSee('Submit response');
    $this->get(route('survei-mitra', ['bahasa' => 'xx']))->assertSee('Submit response');

    $this->post(route('survei-mitra.kirim'), ['bahasa' => 'ja'])->assertSessionHasErrors(['institusi' => '必須項目です。']);

    $kunci = fn ($b) => array_keys(Arr::dot(require lang_path("$b/survei.php")));
    expect($kunci('en'))->toBe($kunci('id'))->and($kunci('ja'))->toBe($kunci('id'));
});

it('menampilkan menu survei hanya selama dibuka dan menyediakan poster QR per bahasa', function () {
    $this->get(route('beranda'))->assertOk()->assertDontSee('Survei Mitra');
    bukaSurvei();
    $this->get(route('beranda'))->assertSee('Survei Mitra')->assertDontSee('Take the survey');

    $this->get(route('admin.survei.qr'))->assertRedirect(route('login'));
    $this->actingAs(petugas('pimpinan'));
    $this->get(route('admin.survei.qr'))->assertOk()->assertSee('No account needed')->assertSee('アカウント登録は不要です')
        ->assertSee(Qr::dataUri(route('survei-mitra'), 600), false);
    $this->get(route('admin.survei.qr', ['bahasa' => 'ja']))->assertDontSee('No account needed')
        ->assertSee(Qr::dataUri(route('survei-mitra', ['bahasa' => 'ja']), 600), false);
});

it('membuka tahun berjalan dan tetap menyimpan hasil tahun sebelumnya', function () {
    bukaSurvei();
    $this->travelTo('2026-12-30 10:00');
    $this->post(route('survei-mitra.kirim'), isianSurvei(['institusi' => 'Mitra Lama (fiktif)', 'skor' => array_fill(1, 12, '2')]))->assertSessionHasNoErrors();
    $this->travelTo('2027-01-02 10:00');
    $this->get(route('survei-mitra'))->assertSee('Thank you');   // pesan dari kiriman sebelumnya
    $this->get(route('survei-mitra'))->assertSee('Survey year 2027')->assertSee('Jan–Jun 2027');

    $this->actingAs(petugas('pimpinan'));
    $this->get(route('admin.survei.qr'))->assertSee('2027');
    Livewire::test(Halaman::class)->assertSet('tahun', '2027')->assertSee('Belum ada jawaban tahun 2027')->assertDontSee('Sebaran jawaban per indikator')
        ->set('tahun', '2026')->assertSee('Mitra Lama (fiktif)')->assertSee('Sebaran jawaban per indikator');

    foreach ([5, 5, 3] as $skor) {
        $this->post(route('survei-mitra.kirim'), isianSurvei(['skor' => array_fill(1, 12, (string) $skor)]))->assertSessionHasNoErrors();
    }
    Livewire::test(Halaman::class)
        ->assertViewHas('ringkas', fn ($r) => $r['n'] === 3)
        ->assertViewHas('butir', fn ($b) => $b[0]['sebaran'] === [1 => 0, 2 => 0, 3 => 1, 4 => 0, 5 => 2])
        ->assertViewHas('perTahun', fn ($p) => $p->pluck('n', 'label')->all() === [2026 => 1, 2027 => 3])
        ->assertSee('Indeks Kepuasan dari tahun ke tahun')->assertSee('Cukup puas: 1, Puas: 0, Sangat puas: 2')
        ->set('tahun', 'semua')->assertViewHas('ringkas', fn ($r) => $r['n'] === 4)->call('ekspor')->assertFileDownloaded();
});
