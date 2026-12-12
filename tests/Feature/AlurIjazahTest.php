<?php

use App\Enums\TahapIjazah;
use App\Livewire\Admin\CetakDraft;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Services\DraftQuota;
use App\Services\IjazahMerge;
use App\Services\TracerHtmlReader;
use App\Services\TracerMatcher;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(MasterSeeder::class);
    $this->gelombang = GelombangYudisium::create([
        'nama' => 'Tahap I', 'tahun_akademik' => '2025/2026',
        'tanggal_lulus' => '2026-09-15', 'tanggal_ijazah' => '2026-10-02',
    ]);
});

function lulusanContoh(array $ubah = []): Lulusan
{
    return Lulusan::create(array_merge([
        'gelombang_id' => GelombangYudisium::first()->id,
        'prodi_id' => Prodi::where('kode_prodi', '14301')->first()->id,
        'nim' => '711430199001',
        'nama' => 'Contoh  Lulusan Satu',
        'tempat_lahir' => 'Manado',
        'tanggal_lahir' => '2004-01-13',
        'nik' => '7171000000000001',
    ], $ubah));
}

it('menyimpan NIK dan PIN terenkripsi dan bisa dicari lewat hash', function () {
    $l = lulusanContoh(['pin' => '405025143012026100007']);
    $mentah = DB::table('lulusan')->where('id', $l->id)->first();
    expect($mentah->pin)->not->toBe('405025143012026100007');
    expect(Lulusan::cariPin('405025143012026100007')->id)->toBe($l->id);
});

it('membatasi draft dua kali dan tidak menghitung segarkan halaman', function () {
    $l = lulusanContoh();
    $kuota = app(DraftQuota::class);

    $kuota->buka($l, 'token-a');
    $kuota->buka($l, 'token-a');          // segarkan: tidak dihitung
    expect($kuota->sisa($l))->toBe(1);

    $kuota->buka($l, 'token-b');
    expect($kuota->sisa($l))->toBe(0);
    expect($l->fresh()->tahap)->toBe(TahapIjazah::DraftDibuka);

    expect(fn () => $kuota->buka($l, 'token-c'))->toThrow(HttpException::class);
    expect($l->riwayat()->count())->toBe(2);
});

it('mengisi makro ijazah dari data master', function () {
    $d = app(IjazahMerge::class)->data(lulusanContoh(['pin' => '405025143012026100007']));
    expect($d['NAMA'])->toBe('Contoh Lulusan Satu');
    expect($d['KODE_PT'])->toBe('405025');
    expect($d['TGL_LULUS'])->toBe('15 September 2026');
    expect($d['TGL_IJAZAH'])->toBe('2 Oktober 2026');
    expect($d['JABATAN_KANAN'])->toBe('Ketua Jurusan Keperawatan');
    expect($d['NAMA_DIREKTUR'])->toBe('Dr. Hanung Prasetya, S.Kp., M.Si.');
});

it('hanya menganggap siap cetak bila disetujui, ber-PIN, dan tanpa masalah', function () {
    $siap = lulusanContoh(['pin' => '405025143012026100007', 'tahap' => TahapIjazah::DisetujuiJurusan]);
    lulusanContoh(['nim' => '711430199002', 'tahap' => TahapIjazah::DisetujuiJurusan]);              // tanpa PIN
    $bermasalah = lulusanContoh(['nim' => '711430199003', 'pin' => '405025143012026100008', 'tahap' => TahapIjazah::DisetujuiJurusan]);
    $bermasalah->masalah()->create(['kategori' => 'NIM', 'catatan' => 'periksa SIAKAD']);

    expect(Lulusan::siapCetak()->pluck('id')->all())->toBe([$siap->id]);
    expect(app(IjazahMerge::class)->kekurangan($bermasalah))->toContain('Ditandai bermasalah');
});

it('membaca ekspor tracer HTML dan mencocokkan NIM', function () {
    $l = lulusanContoh(['nim' => '711430122901']);
    $baris = app(TracerHtmlReader::class)->baca(base_path('tests/fixtures/tracer_contoh.xls'));
    expect($baris)->not->toBeEmpty();
    expect(array_keys($baris[0]))->toContain('Tanggal Lulus.1');

    $hasil = app(TracerMatcher::class)->cocokkan(['NIM' => '711430122901.0']);
    expect($hasil['lulusan']?->id)->toBe($l->id);
    expect($hasil['cara'])->toBe('nim_bersih');
});

it('mencetak draft massal berwatermark oleh petugas tanpa mengurangi kuota lulusan', function () {
    $this->seed(PeranSeeder::class);
    $a = lulusanContoh();
    $b = lulusanContoh(['nim' => '711430199002', 'nama' => 'Contoh Lulusan Dua', 'nik' => '7171000000000002', 'tahap' => TahapIjazah::DikirimLulusan]);
    $akademik = petugas('admin_direktorat');

    Livewire\Livewire::actingAs($akademik)->test(CetakDraft::class)
        ->assertSee('Contoh Lulusan Dua')->assertSee('711430199001')
        ->set('status', 'belum')->assertSee('711430199001')->assertDontSee('711430199002')
        ->set('status', 'dikirim')->assertSee('711430199002')->assertDontSee('711430199001');

    $this->actingAs($akademik)->post(route('admin.cetak-draft.pdf'), ['ids' => [$a->id, $b->id]])
        ->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(app(DraftQuota::class)->sisa($a->fresh()))->toBe(2)
        ->and(Activity::where('description', 'Cetak draft ijazah (petugas)')->first()->properties['jumlah'])->toBe(2);

    $this->post(route('admin.cetak-draft.pdf'), ['ids' => []])->assertSessionHasErrors('ids');
    $this->actingAs(petugas('admin_jurusan', 'Keperawatan'))->get(route('admin.cetak-draft'))->assertForbidden();
    $this->actingAs(petugas('admin_jurusan', 'Keperawatan'))->post(route('admin.cetak-draft.pdf'), ['ids' => [$a->id]])->assertForbidden();
});
