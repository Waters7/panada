<?php

use App\Enums\TahapIjazah;
use App\Livewire\Admin\Dasbor;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\TandaTerimaIjazah;
use App\Services\RekapDasbor;
use Database\Seeders\MasterSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->seed([MasterSeeder::class, PeranSeeder::class]);
    GelombangYudisium::create([
        'nama' => 'Tahap II', 'tahun_akademik' => '2025/2026', 'nomor_sk' => 'SK-UJI',
        'tanggal_lulus' => '2026-12-07', 'tanggal_ijazah' => '2027-01-20', 'batas_verifikasi' => '2026-12-10',
    ]);
    imporContoh();
    $this->akademik = petugas('admin_direktorat');
    $this->l = Lulusan::where('nim', '711430122002')->first();
    $this->l->forceFill(['tahap' => TahapIjazah::SiapDiambil, 'email' => 'lulusan.uji@example.com'])->save();
});

function ttdPng(): string
{
    return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
}

function isianLoket(array $ubah = []): array
{
    return array_merge([
        'cara' => 'loket',
        'tanggal' => now()->format('Y-m-d'), 'jam' => now()->format('H:i'),
        'penerima' => 'sendiri',
        'dokumen' => ['ijazah', 'transkrip'],
        'pemeriksaan' => '1',
        'ttd_penerima' => ttdPng(), 'ttd_petugas' => ttdPng(),
    ], $ubah);
}

it('menyimpan tanda terima di loket dan memindahkan ke Diterima dengan tanggal yang diisi', function () {
    Mail::fake();
    $this->travelTo(now()->setTime(10, 15));

    $this->actingAs($this->akademik)
        ->post(route('admin.tanda-terima.simpan', $this->l), isianLoket())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.tanda-terima', ['nim' => $this->l->nim]));

    $l = $this->l->fresh();
    expect($l->tahap)->toBe(TahapIjazah::Diterima);
    $tt = $l->tandaTerima;
    expect($tt->diterima_at->format('Y-m-d H:i'))->toBe(now()->format('Y-m-d H:i'))
        ->and($tt->diisi_oleh)->toBe('lulusan')
        ->and($tt->kode_qr)->toStartWith('TT-');
    expect($l->riwayat()->where('tahap_ke', TahapIjazah::Diterima->value)->exists())->toBeTrue();
    Storage::disk('local')->assertExists($tt->ttd_petugas_path);

    $this->get(route('admin.tanda-terima.pdf', $tt))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('admin.kode', $tt->kode_qr))->assertRedirect(route('admin.lulusan', $l));
});

it('memakai tanggal koreksi bila dicatat menyusul, dengan alasan wajib', function () {
    $kemarin = now()->subDay()->setTime(14, 30);
    $isi = isianLoket(['tanggal' => $kemarin->format('Y-m-d'), 'jam' => '14:30']);

    $this->actingAs($this->akademik)->post(route('admin.tanda-terima.simpan', $this->l), $isi)
        ->assertSessionHasErrors('alasan_koreksi_tanggal');
    expect($this->l->fresh()->tahap)->toBe(TahapIjazah::SiapDiambil);

    $this->post(route('admin.tanda-terima.simpan', $this->l), $isi + ['alasan_koreksi_tanggal' => 'dicatat menyusul'])
        ->assertSessionHasNoErrors();
    expect($this->l->fresh()->tandaTerima->diterima_at->format('Y-m-d H:i'))->toBe($kemarin->format('Y-m-d H:i'));
});

it('menolak tanda terima untuk tahap selain Siap diambil', function () {
    $this->l->forceFill(['tahap' => TahapIjazah::Tercetak])->save();

    $this->actingAs($this->akademik)->post(route('admin.tanda-terima.simpan', $this->l), isianLoket())
        ->assertStatus(409);
    expect(TandaTerimaIjazah::count())->toBe(0);
});

it('menolak tanda terima bila lulusan bermasalah', function () {
    $this->l->masalah()->create(['kategori' => 'Menunggu dokumen', 'catatan' => 'uji']);

    $this->actingAs($this->akademik)->post(route('admin.tanda-terima.simpan', $this->l), isianLoket())
        ->assertStatus(409);
});

it('mode wisuda menolak simpan tanpa unggahan daftar terima', function () {
    $isi = isianLoket(['cara' => 'wisuda', 'acara_wisuda' => 'Wisuda 2027', 'ttd_penerima' => null, 'penerima' => null]);

    $this->actingAs($this->akademik)->post(route('admin.tanda-terima.simpan', $this->l), $isi)
        ->assertSessionHasErrors('bukti_wisuda');
    expect($this->l->fresh()->tahap)->toBe(TahapIjazah::SiapDiambil);

    $this->post(route('admin.tanda-terima.simpan', $this->l), $isi + [
        'bukti_wisuda' => UploadedFile::fake()->create('daftar-wisuda.pdf', 200, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $tt = $this->l->fresh()->tandaTerima;
    expect($tt->diisi_oleh)->toBe('admin')
        ->and($tt->ttd_penerima_path)->toBeNull()
        ->and($tt->bukti_wisuda_path)->not->toBeNull();
});

it('mewajibkan data dan surat kuasa bila diwakilkan', function () {
    $this->actingAs($this->akademik)
        ->post(route('admin.tanda-terima.simpan', $this->l), isianLoket(['penerima' => 'wakil']))
        ->assertSessionHasErrors(['nama_wakil', 'hp_wakil', 'surat_kuasa', 'ktp_wakil']);
});

it('hanya super admin dan admin direktorat yang bisa membuka tanda terima', function () {
    $this->actingAs(petugas('admin_jurusan', 'Keperawatan'))->get(route('admin.tanda-terima'))->assertForbidden();
    $this->actingAs(petugas('pimpinan'))->post(route('admin.tanda-terima.simpan', $this->l), isianLoket())->assertForbidden();
    $this->actingAs($this->akademik)->get(route('admin.tanda-terima', ['nim' => $this->l->nim]))->assertOk()->assertSee('Simpan Tanda Terima');
});

it('lulusan dapat mengunduh PDF tanda terima setelah diterima', function () {
    $this->actingAs($this->akademik)->post(route('admin.tanda-terima.simpan', $this->l), isianLoket());

    $this->actingAs($this->l->fresh(), 'lulusan')->get(route('lulusan.draft'))->assertOk()->assertSee('Unduh tanda terima');
    $this->get(route('lulusan.tanda-terima'))->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('angka dasbor sama dengan hitungan langsung dari DB', function () {
    Lulusan::where('nim', '711430122003')->first()->forceFill(['tahap' => TahapIjazah::Tercetak])->save();
    Lulusan::where('nim', '711331122002')->first()->forceFill(['tahap' => TahapIjazah::DisetujuiJurusan])->save();
    $this->actingAs($this->akademik)->post(route('admin.tanda-terima.simpan', $this->l), isianLoket());

    $d = app(RekapDasbor::class)->hitung(Lulusan::query());
    $kartu = collect($d['kartu'])->pluck('n', 'kunci');

    expect($kartu['total'])->toBe(Lulusan::count())
        ->and($kartu['verifikasi'])->toBe(Lulusan::where('tahap', '>=', TahapIjazah::DikirimLulusan->value)->count())
        ->and($kartu['disetujui'])->toBe(Lulusan::where('tahap', '>=', TahapIjazah::DisetujuiJurusan->value)->count())
        ->and($kartu['pin'])->toBe(Lulusan::whereNotNull('pin_hash')->count())
        ->and($kartu['tercetak'])->toBe(Lulusan::where('tahap', '>=', TahapIjazah::Tercetak->value)->count())
        ->and($kartu['diterima'])->toBe(Lulusan::where('tahap', TahapIjazah::Diterima->value)->count())
        ->and($kartu['diterima'])->toBe(1)
        ->and($kartu['bermasalah'])->toBe(Lulusan::whereHas('masalah', fn ($m) => $m->where('status', 'terbuka'))->count());
    expect($d['sebaran']->sum(fn ($r) => $r[1]))->toBe(Lulusan::count());
    expect($d['rekapProdi']->sum('n'))->toBe(Lulusan::count());
    expect($d['belumBukaLewatBatas']->count())->toBe(Lulusan::where('tahap', TahapIjazah::Diimpor->value)->count());

    // Layar dasbor menampilkan angka yang sama dan ekspor Excel berjalan.
    Livewire::actingAs($this->akademik)->test(Dasbor::class, ['tahun' => 2026])
        ->assertSee((string) $kartu['total'])
        ->call('ekspor')->assertFileDownloaded();
});

it('admin jurusan hanya melihat angka jurusannya di dasbor', function () {
    $kep = petugas('admin_jurusan', 'Keperawatan');
    $jumlah = Lulusan::whereHas('prodi.jurusan', fn ($q) => $q->where('nama', 'Keperawatan'))->count();

    Livewire::actingAs($kep)->test(Dasbor::class)
        ->assertViewHas('total', $jumlah);
});
