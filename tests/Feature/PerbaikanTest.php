<?php

use App\Enums\TahapIjazah;
use App\Enums\TahapPerbaikan;
use App\Livewire\Admin\Perbaikan;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\PerbaikanIjazah;
use App\Services\LembarPerbaikan;
use App\Support\Tanggal;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const PIN_LAMA = '405025143012026100007';
const PIN_BARU = '405025143012026100099';

beforeEach(function () {
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create([
        'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI',
        'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20',
    ]);
    imporContoh();
    $this->akademik = petugas('admin_direktorat');
    $this->l = Lulusan::where('nim', '711430122002')->first();
    $this->l->forceFill(['pin' => PIN_LAMA, 'tahap' => TahapIjazah::Diterima])->save();
});

function formPerbaikan($test, string $pin = PIN_BARU)
{
    return Livewire::actingAs($test->akademik)->test(Perbaikan::class)
        ->set('nim', $test->l->nim)
        ->set('pinBaru', $pin)
        ->set('baris', [['komponen' => 'tgl', 'tertulis' => '38669', 'seharusnya' => '13 November 2005']]);
}

it('menyarankan angka tanggal Excel 38669 menjadi 13 November 2005', function () {
    expect(Tanggal::saranDariSerial('38669'))->toBe('13 November 2005');
    expect(Tanggal::saranDariSerial('Manado'))->toBeNull();
    expect(Tanggal::saranDariSerial('711430122002'))->toBeNull();

    Livewire::actingAs($this->akademik)->test(Perbaikan::class)
        ->set('nim', $this->l->nim)
        ->set('baris', [['komponen' => 'tgl', 'tertulis' => '38669', 'seharusnya' => '']])
        ->assertSee('13 November 2005')
        ->call('pakaiSaran', 0)
        ->assertSet('baris.0.seharusnya', '13 November 2005');
});

it('mengisi kolom Tertulis dari ijazah lama saat jenis data dipilih', function () {
    Livewire::actingAs($this->akademik)->test(Perbaikan::class)
        ->set('nim', $this->l->nim)
        ->set('baris.0.komponen', 'nama')
        ->assertSet('baris.0.tertulis', 'Christy Anggelia Lasut');
});

it('menolak PIN baru yang sama dengan PIN lama', function () {
    formPerbaikan($this, PIN_LAMA)->call('simpan')->assertHasErrors('pinBaru');
    expect(PerbaikanIjazah::count())->toBe(0);
});

it('menolak PIN kosong, salah prodi, atau sudah dipakai lulusan lain', function () {
    formPerbaikan($this, '')->call('simpan')->assertHasErrors('pinBaru');
    formPerbaikan($this, '405025999992026100099')->call('simpan')->assertHasErrors('pinBaru');

    Lulusan::where('nim', '711430122003')->first()->forceFill(['pin' => PIN_BARU])->save();
    formPerbaikan($this)->call('simpan')->assertHasErrors('pinBaru');
});

it('mewajibkan minimal satu baris Tertulis/Seharusnya yang berbeda', function () {
    formPerbaikan($this)->set('baris', [['komponen' => 'nama', 'tertulis' => 'A', 'seharusnya' => '']])
        ->call('simpan')->assertHasErrors('baris.0.seharusnya');
    formPerbaikan($this)->set('baris', [['komponen' => 'nama', 'tertulis' => 'Sama', 'seharusnya' => 'Sama']])
        ->call('simpan')->assertHasErrors('baris.0.seharusnya');
});

it('menyimpan perbaikan terenkripsi, mencatat riwayat, dan menjalankan tahapnya', function () {
    formPerbaikan($this)->call('simpan')->assertHasNoErrors();

    $p = PerbaikanIjazah::first();
    expect($p->pin_baru)->toBe(PIN_BARU)
        ->and($p->pin_lama)->toBe(PIN_LAMA)
        ->and($p->tahap)->toBe(TahapPerbaikan::Diajukan)
        ->and(DB::table('perbaikan_ijazah')->value('pin_baru'))->not->toBe(PIN_BARU);
    expect($this->l->riwayat()->where('kejadian', 'Perbaikan ijazah diajukan')->exists())->toBeTrue();

    // Perbaikan kedua ditolak selama yang pertama berjalan.
    formPerbaikan($this, '405025143012026100098')->call('simpan')->assertStatus(409);

    $lw = Livewire::actingAs($this->akademik)->test(Perbaikan::class);
    foreach (range(1, 5) as $_) {
        $lw->call('naikTahap', $p->id);
    }
    expect($p->fresh()->tahap)->toBe(TahapPerbaikan::Diserahkan);
    expect($this->l->riwayat()->where('kejadian', 'Perbaikan ijazah: Diserahkan')->exists())->toBeTrue();
});

it('menolak perbaikan untuk ijazah yang belum tercetak', function () {
    $this->l->forceFill(['tahap' => TahapIjazah::DisetujuiJurusan])->save();

    Livewire::actingAs($this->akademik)->test(Perbaikan::class)
        ->set('nim', $this->l->nim)
        ->assertSee('Ijazah belum tercetak');
});

it('membuat lembar .docx dari template dengan tata letak asli (A4 lanskap, margin 12,7 mm, tabel 2 × 100 mm)', function () {
    formPerbaikan($this)->call('simpan');
    $p = PerbaikanIjazah::first();
    $p->update(['baris' => [
        ['komponen' => 'tgl', 'tertulis' => '38669', 'seharusnya' => '13 November 2005'],
        ['komponen' => 'nama', 'tertulis' => 'Christy & Lasut', 'seharusnya' => 'Christy Anggelia Lasut'],
    ]]);

    $berkas = tempnam(sys_get_temp_dir(), 'pb');
    file_put_contents($berkas, app(LembarPerbaikan::class)->docx($p->fresh()));
    $zip = new ZipArchive;
    $zip->open($berkas);
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    @unlink($berkas);

    expect($xml)->toContain('w:orient="landscape"')
        ->toContain('<w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720"')
        ->toContain('<w:gridCol w:w="5669"/><w:gridCol w:w="5669"/>')   // 5669 twip = 100 mm
        ->toContain('alphaModFix amt="5000"')                          // logogram 5%
        ->toContain(PIN_BARU)
        ->toContain('Christy &amp; Lasut')
        ->not->toContain('484012025100057')
        ->not->toContain('${');
    expect(substr_count($xml, '<w:tr '))->toBe(3);                       // kepala + 2 baris
});

it('membuat PDF lembar perbaikan A4 lanskap dan bisa diunduh petugas akademik saja', function () {
    formPerbaikan($this)->call('simpan');
    $p = PerbaikanIjazah::first();

    $pdf = $this->actingAs($this->akademik)->get(route('admin.perbaikan.lembar', [$p, 'pdf']));
    $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($pdf->getContent())->toMatch('/MediaBox \[0 0 841\.89\d* 595\.2\d*\]/');   // 297 × 210 mm

    $this->get(route('admin.perbaikan.lembar', [$p, 'docx']))->assertOk()->assertDownload();

    $this->actingAs(petugas('admin_jurusan', 'Keperawatan'))->get(route('admin.perbaikan'))->assertForbidden();
    $this->get(route('admin.perbaikan.lembar', [$p, 'pdf']))->assertForbidden();
});
