<?php

use App\Http\Controllers\Admin\BerkasController;
use App\Http\Controllers\Admin\CariCepatController;
use App\Http\Controllers\Admin\CetakDraftController;
use App\Http\Controllers\Admin\CetakIjazahController;
use App\Http\Controllers\Admin\DokumenSkController;
use App\Http\Controllers\Admin\PerbaikanController;
use App\Http\Controllers\Admin\SumpahController;
use App\Http\Controllers\Admin\TandaTerimaController;
use App\Http\Controllers\Admin\TandaTerimaMassalController;
use App\Http\Controllers\BantuanController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BukuAlumniController;
use App\Http\Controllers\GantiSandiController;
use App\Http\Controllers\Lulusan\AuthController;
use App\Http\Controllers\Lulusan\DraftController;
use App\Http\Controllers\Lulusan\TandaTerimaLulusanController;
use App\Http\Controllers\SurveiMitraController;
use App\Livewire\Admin;
use App\Livewire\IsiTracer;
use Illuminate\Support\Facades\Route;

// ---------------- Publik ----------------
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/cek-status', [BerandaController::class, 'cekStatus'])->middleware('throttle:cek-status')->name('cek-status');
Route::get('/bantuan', [BantuanController::class, 'form'])->name('bantuan');
Route::post('/bantuan', [BantuanController::class, 'kirim'])->middleware('throttle:5,10')->name('bantuan.kirim');
Route::post('/bantuan/cek', [BantuanController::class, 'cek'])->middleware('throttle:10,10')->name('bantuan.cek');

// Survei kepuasan institusi mitra luar negeri: diisi instansi tanpa akun.
Route::get('/survei-mitra', [SurveiMitraController::class, 'form'])->name('survei-mitra');
Route::post('/survei-mitra', [SurveiMitraController::class, 'kirim'])->middleware('throttle:10,10')->name('survei-mitra.kirim');

// Tracer study tahun lulus yang disurvei: diisi alumni tanpa login, diperiksa petugas di admin.tracer.kiriman.
Route::livewire('/isi-tracer', IsiTracer::class)->middleware('throttle:60,1')->name('isi-tracer');

// ---------------- Lulusan (guard "lulusan") ----------------
// Tautan/QR isi tanda terima: /terima/{nim} membuka halaman masuk dengan NIM terisi, lalu formulir tanda terima.
Route::get('/terima/{nim?}', [TandaTerimaLulusanController::class, 'tautan'])->where('nim', '[0-9]{5,20}')->name('terima');
Route::middleware('guest:lulusan')->group(function () {
    Route::get('/masuk-lulusan', [AuthController::class, 'form'])->name('lulusan.masuk');
    Route::post('/masuk-lulusan', [AuthController::class, 'masuk'])->name('lulusan.masuk.kirim');
});

Route::middleware('auth:lulusan')->prefix('lulusan')->name('lulusan.')->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');
    Route::get('/draft', [DraftController::class, 'show'])->name('draft');
    Route::post('/draft/buka', [DraftController::class, 'buka'])->middleware('throttle:10,1')->name('buka');
    Route::get('/draft/gambar.png', [DraftController::class, 'gambar'])->middleware('throttle:30,1')->name('draft.gambar');
    Route::post('/verifikasi', [DraftController::class, 'kirim'])->name('kirim');
    Route::get('/lembar-verifikasi.pdf', [DraftController::class, 'lembar'])->name('lembar');
    Route::get('/foto', [DraftController::class, 'foto'])->name('foto');
    Route::get('/tanda-terima.pdf', [DraftController::class, 'tandaTerima'])->name('tanda-terima');
    Route::get('/isi-tanda-terima', [TandaTerimaLulusanController::class, 'form'])->name('isi-tanda-terima');
    Route::post('/isi-tanda-terima', [TandaTerimaLulusanController::class, 'simpan'])->middleware('throttle:10,1')->name('isi-tanda-terima.simpan');
    Route::post('/kontak', [DraftController::class, 'kontak'])->middleware('throttle:10,1')->name('kontak');
});

// ---------------- Buku alumni (lulusan atau petugas yang sudah masuk) ----------------
Route::middleware(['auth:web,lulusan', 'wajibGantiSandi', 'wajib2fa'])->prefix('buku-alumni')->name('buku.')->group(function () {
    Route::get('/', [BukuAlumniController::class, 'rak'])->name('rak');
    // {gel} = gelombang ke-n pada tahun itu (urut tanggal yudisium); satu buku per gelombang.
    Route::get('/{tahun}/{gel?}', [BukuAlumniController::class, 'baca'])->whereNumber(['tahun', 'gel'])->name('baca');
    Route::get('/{tahun}/cetak.pdf', [BukuAlumniController::class, 'pdf'])->whereNumber('tahun')->middleware('throttle:6,1')->name('pdf');
    Route::get('/{tahun}/{gel}/cetak.pdf', [BukuAlumniController::class, 'pdf'])->whereNumber(['tahun', 'gel'])->middleware('throttle:6,1')->name('pdf.gelombang');
    Route::get('/foto/{lulusan}', [BukuAlumniController::class, 'foto'])->name('foto');
    Route::post('/{tahun}/pengaturan', [BukuAlumniController::class, 'simpan'])->whereNumber('tahun')->name('simpan');
    Route::get('/foto-direktur', [BukuAlumniController::class, 'fotoDirektur'])->name('foto-direktur');
    Route::post('/direktur', [BukuAlumniController::class, 'simpanDirektur'])->name('direktur');
});
Route::post('/lulusan/privasi-buku', [BukuAlumniController::class, 'privasi'])->middleware('auth:lulusan')->name('lulusan.privasi');

// ---------------- Petugas ----------------
Route::middleware('auth')->group(function () {
    Route::get('/petugas/ganti-sandi', [GantiSandiController::class, 'form'])->name('petugas.ganti-sandi');
    Route::post('/petugas/ganti-sandi', [GantiSandiController::class, 'simpan'])->middleware('throttle:6,1')->name('petugas.ganti-sandi.simpan');
});

// Area petugas: akun dengan minimal satu peran; tiap menu dijaga hak aksesnya (App\Support\HakAkses, menu Hak Akses).
$petugas = ['auth', 'verified', 'wajibGantiSandi', 'wajib2fa', 'petugas'];

Route::middleware($petugas)->prefix('admin')->name('admin.')->group(function () {
    Route::livewire('/', Admin\Dasbor::class)->name('dasbor');   // tanpa dasbor.lihat → diarahkan ke menu pertama yang boleh
    Route::get('/cari-cepat', CariCepatController::class)->middleware('throttle:60,1')->name('cari');
    Route::livewire('/checklist', Admin\ChecklistGelombang::class)->middleware('permission:status.lihat')->name('checklist');
    Route::livewire('/monitoring-tanda-terima', Admin\MonitoringTandaTerima::class)->middleware('permission:status.lihat')->name('monitoring-tanda-terima');
    Route::livewire('/status-ijazah', Admin\StatusIjazah::class)->middleware('permission:status.lihat')->name('status');
    Route::livewire('/tahun-data', Admin\TahunData::class)->middleware('permission:master.lihat')->name('tahun-data');
    Route::livewire('/master', Admin\DataMaster::class)->middleware('permission:master.lihat')->name('master');
    Route::get('/dokumen-sk/{dokumenSk}', DokumenSkController::class)->middleware('permission:master.lihat')->name('dokumen-sk');

    Route::livewire('/bantuan', Admin\Bantuan::class)->middleware('permission:bantuan.kelola')->name('bantuan');
    Route::livewire('/isi-pin', Admin\IsiPin::class)->middleware('permission:pin.isi')->name('isi-pin');
    Route::livewire('/survei-mitra', Admin\SurveiMitra::class)->middleware('permission:survei.lihat')->name('survei');
    Route::get('/survei-mitra/qr', [SurveiMitraController::class, 'qr'])->middleware('permission:survei.lihat')->name('survei.qr');
    Route::livewire('/data-alumni', Admin\DataAlumni::class)->middleware('permission:alumni.data')->name('data-alumni');
    Route::livewire('/calon-wisudawan', Admin\CalonWisudawan::class)->middleware('permission:calon.input|calon.validasi')->name('calon');
    Route::get('/impor/template-calon.xlsx', [BerkasController::class, 'templateImpor'])->middleware('permission:impor.yudisium|calon.input')->name('impor.template');
    Route::middleware('permission:impor.yudisium')->group(function () {
        Route::livewire('/impor', Admin\Impor::class)->name('impor');
        Route::get('/impor/{impor}/bermasalah.xlsx', [BerkasController::class, 'barisBermasalah'])->name('impor.unduh');
    });

    Route::middleware('permission:verifikasi.kelola')->group(function () {
        Route::livewire('/verifikasi', Admin\Verifikasi::class)->name('verifikasi');
        Route::livewire('/lulusan/{lulusan}', Admin\LulusanDetail::class)->name('lulusan');
        Route::get('/berkas/lulusan/{lulusan}/{jenis}/{kunci?}', [BerkasController::class, 'lulusan'])->name('berkas');
        Route::get('/lulusan/{lulusan}/lembar-verifikasi.pdf', [BerkasController::class, 'lembar'])->name('lembar');
    });

    // Cetak ijazah (aturan 6).
    Route::middleware('permission:ijazah.cetak')->group(function () {
        Route::post('/cetak/lulusan/{lulusan}', [BerkasController::class, 'cetakSatuan'])->name('cetak.satuan');
        Route::post('/cetak/prodi', [BerkasController::class, 'cetakProdi'])->name('cetak.prodi');
        Route::get('/cetak/halaman-uji.pdf', [BerkasController::class, 'halamanUji'])->name('cetak.uji');
        Route::livewire('/cetak-ijazah', Admin\CetakIjazah::class)->name('cetak-ijazah');
        Route::post('/cetak-ijazah', [CetakIjazahController::class, 'cetak'])->middleware('throttle:10,1')->name('cetak-ijazah.cetak');
        Route::get('/cetak-ijazah/{batch}.pdf', [CetakIjazahController::class, 'pdf'])->whereNumber('batch')->middleware('throttle:20,1')->name('cetak-ijazah.pdf');
        Route::livewire('/cetak-draft', Admin\CetakDraft::class)->name('cetak-draft');
        Route::post('/cetak-draft/draft.pdf', CetakDraftController::class)->middleware('throttle:10,1')->name('cetak-draft.pdf');
    });

    // Tanda terima → tahap Diterima (aturan 5 & 7).
    Route::middleware('permission:tanda_terima.kelola')->group(function () {
        Route::get('/tanda-terima', [TandaTerimaController::class, 'form'])->name('tanda-terima');
        Route::get('/tanda-terima/wisuda-massal', [TandaTerimaMassalController::class, 'form'])->name('tanda-terima.massal');
        Route::post('/tanda-terima/wisuda-massal', [TandaTerimaMassalController::class, 'simpan'])->middleware('throttle:10,1')->name('tanda-terima.massal.simpan');
        Route::post('/tanda-terima/{lulusan}', [TandaTerimaController::class, 'simpan'])->name('tanda-terima.simpan');
        Route::get('/tanda-terima/{tandaTerima}/pdf', [TandaTerimaController::class, 'pdf'])->name('tanda-terima.pdf');
        Route::get('/tanda-terima/{tandaTerima}/berkas/{jenis}', [TandaTerimaController::class, 'berkas'])->name('tanda-terima.berkas');
        Route::get('/tanda-terima/isian/{lulusan}/{jenis}', [TandaTerimaController::class, 'berkasIsian'])->name('tanda-terima.isian');
        Route::get('/tanda-terima/qr', [TandaTerimaController::class, 'qr'])->name('tanda-terima.qr');
    });

    // Sumpah profesi (SPEC Modul 4, kerangka).
    Route::middleware('permission:sumpah.kelola')->group(function () {
        Route::livewire('/sumpah', Admin\SumpahAlumni::class)->name('sumpah');
        Route::livewire('/sumpah/pengaturan', Admin\SumpahPengaturan::class)->name('sumpah.pengaturan');
        Route::livewire('/sumpah/acara', Admin\Sumpah::class)->name('sumpah.acara');
        Route::get('/sumpah/gelombang/{gelombang}/naskah.pdf', [SumpahController::class, 'naskahGelombang'])->middleware('throttle:20,1')->name('sumpah.naskah.gelombang');
        Route::get('/sumpah/{acara}/dokumen/{jenis}', [SumpahController::class, 'dokumen'])->name('sumpah.dokumen');
        Route::get('/sumpah/{acara}/naskah.pdf', [SumpahController::class, 'naskah'])->middleware('throttle:20,1')->name('sumpah.naskah');
        Route::get('/sumpah/hadir/{peserta}', [SumpahController::class, 'hadir'])->middleware('signed')->name('sumpah.hadir');
    });

    // Perbaikan ijazah (SPEC Modul 7).
    Route::middleware('permission:perbaikan.kelola')->group(function () {
        Route::livewire('/perbaikan', Admin\Perbaikan::class)->name('perbaikan');
        Route::get('/perbaikan/{perbaikan}/lembar.{format}', [PerbaikanController::class, 'lembar'])->whereIn('format', ['pdf', 'docx'])->name('perbaikan.lembar');
    });

    // Tracer study (aturan 6: admin_tracer hanya modul ini).
    Route::livewire('/tracer', Admin\Tracer::class)->middleware('permission:tracer.kelola')->name('tracer');
    Route::livewire('/tracer/isi-manual', Admin\TracerManual::class)->middleware('permission:tracer.kelola')->name('tracer.manual');
    Route::livewire('/tracer/kiriman', Admin\TracerKiriman::class)->middleware('permission:tracer.kelola')->name('tracer.kiriman');

    Route::livewire('/pengguna', Admin\Pengguna::class)->middleware('permission:pengguna.kelola')->name('pengguna');
    Route::livewire('/hak-akses', Admin\HakAkses::class)->middleware('permission:hakakses.atur')->name('hak-akses');
    Route::livewire('/integrasi', Admin\Integrasi::class)->middleware('permission:integrasi.kelola')->name('integrasi');
    Route::livewire('/pengaturan-notifikasi', Admin\PengaturanNotifikasi::class)->middleware('permission:notifikasi.atur')->name('notifikasi');
});

// Hasil pindai QR lembar verifikasi → profil lulusan (petugas).
Route::get('/v/{kode}', [BerkasController::class, 'kode'])->middleware([...$petugas, 'permission:verifikasi.kelola'])->name('admin.kode');

require __DIR__.'/settings.php';
