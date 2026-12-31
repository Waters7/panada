<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kiriman tracer dari halaman tanpa login. Terpisah dari tracer_manual; NIM boleh berulang (duplikat diterima, lalu ditandai). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_kiriman', function (Blueprint $t) {
            $t->id();
            $t->string('nim', 20)->index();
            $t->string('nama');
            $t->string('kode_prodi', 5);
            $t->unsignedSmallInteger('tahun_lulus')->index();
            $t->boolean('lanjut_studi');
            $t->boolean('bekerja');
            $t->string('alasan_tidak_bekerja')->nullable();
            $t->string('jenis_tempat_kerja')->nullable();
            $t->boolean('sesuai_profesi')->nullable();
            $t->string('bidang')->nullable();
            $t->string('jabatan')->nullable();
            $t->string('instansi')->nullable();
            $t->string('provinsi', 60)->nullable();
            $t->string('negara', 80)->nullable();
            $t->date('tgl_kerja_pertama')->nullable();
            $t->string('status_kepegawaian', 80)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracer_kiriman');
    }
};
