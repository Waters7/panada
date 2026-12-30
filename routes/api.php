<?php

use App\Http\Controllers\Api\IntegrasiController;
use Illuminate\Support\Facades\Route;

// API untuk aplikasi lain: /api/v1/... baca-saja kecuali riwayat organisasi, dengan token per aplikasi (docs/API-INTEGRASI.md).
Route::prefix('v1')->name('api.')->group(function () {
    Route::get('/prodi', [IntegrasiController::class, 'prodi'])->middleware('klienApi:prodi.baca')->name('prodi');
    Route::get('/gelombang', [IntegrasiController::class, 'gelombang'])->middleware('klienApi:gelombang.baca')->name('gelombang');
    Route::get('/agenda', [IntegrasiController::class, 'agenda'])->middleware('klienApi:agenda.baca')->name('agenda');
    Route::get('/lulusan', [IntegrasiController::class, 'lulusan'])->middleware('klienApi:lulusan.baca')->name('lulusan');
    Route::get('/lulusan/{nim}', [IntegrasiController::class, 'satu'])->where('nim', '[0-9]{5,20}')->middleware('klienApi:lulusan.baca')->name('lulusan.satu');
    Route::post('/riwayat-organisasi', [IntegrasiController::class, 'riwayatOrganisasi'])->middleware('klienApi:organisasi.tulis')->name('riwayat-organisasi');
});
