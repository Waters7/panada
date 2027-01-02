<?php

use App\Enums\TahapIjazah;
use App\Livewire\Admin\Dasbor;
use App\Livewire\Admin\MonitoringTandaTerima;
use App\Livewire\Admin\StatusIjazah;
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

it('mencatat tanda terima wisuda massal dengan satu daftar terima dan melewati yang belum siap', function () {
    Mail::fake();
    $kedua = Lulusan::where('nim', '!=', $this->l->nim)->whereNotNull('pin_hash')->first() ?? Lulusan::where('nim', '!=', $this->l->nim)->first();
    $kedua->forceFill(['tahap' => TahapIjazah::SiapDiambil])->save();
    $belum = Lulusan::whereNotIn('id', [$this->l->id, $kedua->id])->first();      // masih Diimpor
    $g = $this->l->gelombang;

    $this->actingAs($this->akademik)->get(route('admin.tanda-terima.massal', ['gel' => $g->id]))
        ->assertOk()->assertSee($this->l->nama)->assertSee('Belum bisa dicatat');

    $isian = [
        'gelombang_id' => $g->id, 'ids' => [$this->l->id, $kedua->id, $belum->id],
        'acara_wisuda' => 'Wisuda Uji', 'tanggal' => '2026-10-02', 'jam' => '09:30',
        'dokumen' => ['ijazah', 'transkrip'], 'ttd_petugas' => ttdPng(),
    ];
    $this->post(route('admin.tanda-terima.massal.simpan'), $isian)->assertSessionHasErrors('bukti_wisuda');
    $this->post(route('admin.tanda-terima.massal.simpan'), $isian + ['bukti_wisuda' => UploadedFile::fake()->create('daftar-terima.pdf', 300, 'application/pdf')])
        ->assertSessionHasNoErrors()->assertRedirect();

    expect($this->l->fresh()->tahap)->toBe(TahapIjazah::Diterima)
        ->and($kedua->fresh()->tahap)->toBe(TahapIjazah::Diterima)
        ->and($belum->fresh()->tahap)->not->toBe(TahapIjazah::Diterima);
    $tt = TandaTerimaIjazah::whereIn('lulusan_id', [$this->l->id, $kedua->id])->get();
    expect($tt)->toHaveCount(2)
        ->and($tt->pluck('bukti_wisuda_path')->unique())->toHaveCount(1)
        ->and($tt->first()->diterima_at->format('Y-m-d H:i'))->toBe('2026-10-02 09:30')
        ->and($tt->first()->diisi_oleh)->toBe('admin');
    Mail::assertNothingSent();

    $this->actingAs(petugas('admin_jurusan', 'Keperawatan'))->get(route('admin.tanda-terima.massal'))->assertForbidden();
});

it('menyaring lulusan tanpa PIN dan mengurutkan tabel status ijazah', function () {
    $tanpa = Lulusan::whereNull('pin_hash')->count();
    $c = Livewire::actingAs($this->akademik)->test(StatusIjazah::class);
    if ($tanpa > 0) {
        $c->assertSee("{$tanpa} lulusan belum ada PIN");
    }
    $c->set('pin', 'belum')->assertViewHas('daftar', fn ($d) => $d->total() === $tanpa);
    $c->set('pin', '')->call('urutkan', 'nama')
        ->assertViewHas('daftar', fn ($d) => $d->getCollection()->pluck('nama')->all() === $d->getCollection()->pluck('nama')->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all())
        ->call('urutkan', 'nama')->assertSet('arah', 'desc')
        ->call('urutkan', 'bukan_kolom')->assertSet('urut', 'nama');
});

it('tautan /terima/{nim} mengarahkan ke masuk dengan NIM terisi lalu kembali ke formulir tanda terima', function () {
    $this->get(route('terima', $this->l->nim))->assertRedirect(route('lulusan.masuk', ['nim' => $this->l->nim]));
    $this->get(route('lulusan.masuk', ['nim' => $this->l->nim]))->assertOk()->assertSee('value="'.$this->l->nim.'"', false);

    // Sudah masuk sebagai lulusan lain: dikeluarkan agar tidak mengisi atas nama orang lain.
    $lain = Lulusan::where('nim', '!=', $this->l->nim)->first();
    $this->actingAs($lain, 'lulusan')->get(route('terima', $this->l->nim))->assertRedirect(route('lulusan.masuk', ['nim' => $this->l->nim]));
    expect(auth('lulusan')->check())->toBeFalse();

    $this->actingAs($this->l, 'lulusan')->get(route('terima', $this->l->nim))->assertRedirect(route('lulusan.isi-tanda-terima'));
});

it('lulusan mengisi tanda terima dari HP, petugas menyelesaikan memakai isian itu', function () {
    Mail::fake();
    $this->actingAs($this->l, 'lulusan')->get(route('lulusan.isi-tanda-terima'))->assertOk()->assertSee('Ijazah diambil oleh');
    $this->post(route('lulusan.isi-tanda-terima.simpan'), [
        'penerima' => 'wakil', 'nama_wakil' => 'Ibu Uji', 'hubungan_wakil' => 'Orang tua', 'hp_wakil' => '0812 3456 7890',
        'surat_kuasa' => UploadedFile::fake()->create('kuasa.pdf', 50, 'application/pdf'),
        'ktp_wakil' => UploadedFile::fake()->image('ktp.jpg'),
        'pemeriksaan' => '1', 'ttd_penerima' => ttdPng(),
    ])->assertSessionHasNoErrors()->assertRedirect(route('lulusan.isi-tanda-terima'));

    $isian = $this->l->pengisianTandaTerima()->sole();
    expect($isian->penerima)->toBe('wakil')->and($this->l->fresh()->tahap)->toBe(TahapIjazah::SiapDiambil);   // belum Diterima
    auth('lulusan')->logout();

    $this->actingAs($this->akademik, 'web')->get(route('admin.tanda-terima', ['nim' => $this->l->nim]))->assertOk()
        ->assertSee('Sudah diisi lulusan dari HP')->assertSee('Ibu Uji');
    $this->get(route('admin.tanda-terima.isian', [$this->l, 'ttd']))->assertOk();

    // Tanpa TTD penerima & berkas wakil di form petugas: diambil dari isian.
    $this->post(route('admin.tanda-terima.simpan', $this->l), isianLoket(['pakai_isian' => '1', 'penerima' => 'sendiri', 'ttd_penerima' => null]))
        ->assertSessionHasNoErrors();

    $tt = TandaTerimaIjazah::sole();
    expect($this->l->fresh()->tahap)->toBe(TahapIjazah::Diterima)
        ->and($tt->penerima)->toBe('wakil')->and($tt->nama_wakil)->toBe('Ibu Uji')->and($tt->diisi_oleh)->toBe('lulusan')
        ->and($tt->ttd_penerima_path)->toBe($isian->ttd_penerima_path)->and($tt->surat_kuasa_path)->toBe($isian->surat_kuasa_path)
        ->and($this->l->pengisianTandaTerima()->exists())->toBeFalse();
});

it('belum bisa mengisi tanda terima bila ijazah belum siap diambil (mis. belum dicetak)', function () {
    $this->l->forceFill(['tahap' => TahapIjazah::Diimpor])->save();
    $this->actingAs($this->l, 'lulusan')->get(route('lulusan.isi-tanda-terima'))->assertOk()
        ->assertSee('Belum bisa diisi')->assertDontSee('Ijazah diambil oleh');
    $this->post(route('lulusan.isi-tanda-terima.simpan'), ['penerima' => 'sendiri', 'pemeriksaan' => '1', 'ttd_penerima' => ttdPng()])->assertStatus(409);
    expect($this->l->pengisianTandaTerima()->exists())->toBeFalse();
});

it('menampilkan lembar QR isi tanda terima untuk lulusan siap diambil', function () {
    $this->actingAs($this->akademik)->get(route('admin.tanda-terima.qr'))->assertOk()
        ->assertSee($this->l->nama)->assertSee('QR umum loket');
    $this->actingAs(petugas('admin_jurusan'))->get(route('admin.tanda-terima.qr'))->assertForbidden();
});

it('memantau siapa yang sudah dan belum tanda tangan tanda terima per tahun dan gelombang', function () {
    Mail::fake();
    $this->actingAs($this->akademik)->post(route('admin.tanda-terima.simpan', $this->l), isianLoket())->assertSessionHasNoErrors();

    $lain = Lulusan::where('id', '!=', $this->l->id)->orderBy('id')->get();
    $isi = $lain[0];
    $isi->forceFill(['tahap' => TahapIjazah::SiapDiambil])->save();
    $isi->pengisianTandaTerima()->create(['penerima' => 'sendiri', 'ttd_penerima_path' => 'x.png', 'pemeriksaan_ok' => true]);
    $siap = $lain[1];
    $siap->forceFill(['tahap' => TahapIjazah::SiapDiambil])->save();
    $n = Lulusan::count();

    $this->get(route('admin.monitoring-tanda-terima'))->assertOk()->assertSee('Monitoring tanda terima');

    $uji = Livewire::actingAs($this->akademik)->test(MonitoringTandaTerima::class)
        ->assertSet('tahun', '2026')
        ->assertViewHas('total', fn ($t) => $t['n'] === $n && $t['sudah'] === 2 && $t['belum'] === $n - 2
            && $t['per']['loket'] === 1 && $t['per']['isian'] === 1 && $t['per']['siap'] === 1)
        ->assertSee('Tahap II')->assertSee('PDF tanda terima');

    $uji->set('status', 'sudah')->assertViewHas('daftar', fn ($d) => $d->pluck('l.id')->sort()->values()->all() === collect([$this->l->id, $isi->id])->sort()->values()->all());
    $uji->set('status', 'siap')->assertViewHas('daftar', fn ($d) => $d->pluck('l.id')->all() === [$siap->id])->assertSee('Catat penyerahan');
    $uji->set('status', 'belum')->assertViewHas('daftar', fn ($d) => $d->count() === $n - 2);

    // Admin jurusan hanya melihat jurusannya; tanpa hak tanda terima tidak ada tautan PDF.
    $kep = petugas('admin_jurusan', 'Keperawatan');
    $jumlah = Lulusan::whereHas('prodi.jurusan', fn ($q) => $q->where('nama', 'Keperawatan'))->count();
    Livewire::actingAs($kep)->test(MonitoringTandaTerima::class)
        ->assertViewHas('total', fn ($t) => $t['n'] === $jumlah)->assertDontSee('PDF tanda terima');
    $this->actingAs(petugas('admin_tracer'))->get(route('admin.monitoring-tanda-terima'))->assertForbidden();
});

it('menampilkan bagian yang ditunjuk panduan tanda terima', function () {
    $this->actingAs($this->akademik);
    $ada = function (string $url, array $bagian) {
        $h = $this->get($url)->assertOk();
        foreach ($bagian as $b) {
            $h->assertSee('data-panduan="'.$b.'"', false);
        }
    };
    $loket = route('admin.tanda-terima', ['nim' => $this->l->nim]);
    $ada($loket, ['terima-nim', 'terima-data', 'terima-qr', 'terima-cara', 'terima-waktu', 'terima-penerima', 'terima-dokumen', 'terima-ttd', 'terima-simpan']);
    $ada(route('admin.tanda-terima.massal', ['gel' => $this->l->gelombang_id]), ['massal-saring', 'massal-daftar', 'massal-bukti', 'massal-catat']);
    $ada(route('admin.monitoring-tanda-terima'), ['pantau-terima']);

    $this->post(route('admin.tanda-terima.simpan', $this->l), isianLoket())->assertSessionHasNoErrors();
    $ada($loket, ['terima-selesai']);
});
