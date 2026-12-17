<?php

use App\Http\Controllers\Api\IntegrasiController;
use Illuminate\Support\Facades\Route;

// API baca-saja untuk aplikasi lain: /api/v1/... dengan token per aplikasi (docs/API-INTEGRASI.md).
Route::prefix('v1')->name('api.')->group(function () {
    Route::get('/prodi', [IntegrasiController::class, 'prodi'])->middleware('klienApi:prodi.baca')->name('prodi');
    Route::get('/gelombang', [IntegrasiController::class, 'gelombang'])->middleware('klienApi:gelombang.baca')->name('gelombang');
    Route::get('/lulusan', [IntegrasiController::class, 'lulusan'])->middleware('klienApi:lulusan.baca')->name('lulusan');
    Route::get('/lulusan/{nim}', [IntegrasiController::class, 'satu'])->where('nim', '[0-9]{5,20}')->middleware('klienApi:lulusan.baca')->name('lulusan.satu');
});
