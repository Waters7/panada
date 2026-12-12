<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracer_import', function (Blueprint $t) {
            $t->id();
            $t->string('nama_berkas');
            $t->date('cakupan_per');
            $t->unsignedInteger('jumlah_baris');
            $t->foreignId('user_id')->constrained('users');
            $t->timestamps();
        });

        Schema::create('tracer_jawaban', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tracer_import_id')->constrained('tracer_import')->cascadeOnDelete();
            $t->foreignId('lulusan_id')->nullable()->constrained('lulusan')->nullOnDelete();
            $t->enum('cara_cocok', ['nim', 'nim_bersih', 'nama', 'manual'])->nullable();
            $t->boolean('perlu_konfirmasi')->default(false);
            $t->string('nim_mentah')->nullable();
            $t->string('nama_mentah')->nullable();
            $t->string('prodi_mentah')->nullable();
            $t->date('tanggal_lulus')->nullable();
            $t->boolean('ada_jawaban')->default(false);
            $t->boolean('bekerja')->nullable();
            $t->string('jenis_tempat_kerja')->nullable();
            $t->date('tgl_kerja_pertama')->nullable();
            $t->string('negara_kerja')->nullable();
            $t->boolean('lanjut_studi')->nullable();
            $t->string('wa')->nullable();
            $t->string('email')->nullable();
            $t->json('data');                             // seluruh 50 kolom
            $t->timestamps();
        });

        Schema::create('pengingat', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->enum('kanal', ['wa', 'email']);
            $t->string('templat');
            $t->enum('status', ['antre', 'terkirim', 'gagal'])->default('antre');
            $t->text('galat')->nullable();
            $t->timestamp('dikirim_at')->nullable();
            $t->timestamps();
        });

        Schema::create('buku_alumni', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun_lulus')->unique();
            $t->string('judul');
            $t->text('sambutan')->nullable();
            $t->boolean('terbit')->default(false);
            $t->timestamps();
        });

        Schema::create('sumpah_acara', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->dateTime('waktu');
            $t->string('tempat');
            $t->string('pejabat');
            $t->json('rohaniawan')->nullable();           // {"Islam": "...", "Kristen": "..."}
            $t->timestamps();
        });

        Schema::create('sumpah_peserta', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sumpah_acara_id')->constrained('sumpah_acara')->cascadeOnDelete();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->timestamp('hadir_at')->nullable();
            $t->unique(['sumpah_acara_id', 'lulusan_id']);
        });
    }

    public function down(): void
    {
        foreach (['sumpah_peserta', 'sumpah_acara', 'buku_alumni', 'pengingat', 'tracer_jawaban', 'tracer_import'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
