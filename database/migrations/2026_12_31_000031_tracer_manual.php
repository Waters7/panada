<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jawaban tracer yang diisikan petugas untuk alumni yang belum mengisi di SI-Poltekkes (kolom templat TRACER-XLSX-2). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_manual', function (Blueprint $t) {
            $t->id();
            // Alumni tahun lama (mis. lulusan 2025) tidak ada di tabel lulusan, jadi identitasnya disimpan di sini.
            $t->string('nim', 20)->unique();
            $t->string('nama');
            $t->string('kode_prodi', 5);
            $t->unsignedSmallInteger('tahun_lulus')->index();
            $t->foreignId('lulusan_id')->nullable()->unique()->constrained('lulusan')->nullOnDelete();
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
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracer_manual');
    }
};
