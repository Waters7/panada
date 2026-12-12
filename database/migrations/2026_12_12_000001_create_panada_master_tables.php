<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perguruan_tinggi', function (Blueprint $t) {
            $t->id();
            $t->string('kode_pt', 6);                     // 405025
            $t->string('nama');                           // Politeknik Kesehatan Kementerian Kesehatan Manado
            $t->string('kota');                           // Manado
            $t->timestamps();
        });

        Schema::create('jurusan', function (Blueprint $t) {
            $t->id();
            $t->string('nama')->unique();                 // Keperawatan, Kebidanan, ...
            $t->string('singkatan')->nullable();
            $t->timestamps();
        });

        Schema::create('prodi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('jurusan_id')->constrained('jurusan');
            $t->string('kode_prodi', 5)->nullable();      // 14301; null = belum diisi
            $t->string('nama_singkat');                   // STr Keperawatan
            $t->string('nama_resmi');                     // Program Studi Keperawatan Program Sarjana Terapan
            $t->enum('jenjang', ['D3', 'STr', 'Profesi']);
            $t->enum('kelas', ['Reguler', 'RPL'])->default('Reguler');
            $t->string('gelar');                          // Sarjana Terapan Keperawatan (S.Tr.Kep.)
            $t->string('label_rekap_tracer')->nullable(); // NERS, D4, PROMKES, D3, D4 RPL, D3 REG
            $t->string('label_tracer_kuesioner')->nullable(); // "(D4) Keperawatan"
            $t->boolean('wajib_sumpah')->default(false);
            $t->string('template_ijazah')->default('standar');
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->timestamps();
            $t->unique(['kode_prodi', 'kelas']);
        });

        Schema::create('penandatangan', function (Blueprint $t) {
            $t->id();
            $t->enum('jabatan', ['direktur', 'wadir_akademik', 'kajur']);
            $t->foreignId('jurusan_id')->nullable()->constrained('jurusan');
            $t->string('nama_gelar');
            $t->string('nip', 25);
            $t->date('mulai');
            $t->date('selesai')->nullable();
            $t->timestamps();
            $t->index(['jabatan', 'jurusan_id', 'mulai']);
        });

        Schema::create('gelombang_yudisium', function (Blueprint $t) {
            $t->id();
            $t->string('nama');                           // Tahap II
            $t->string('tahun_akademik', 9);              // 2025/2026
            $t->string('nomor_sk')->nullable();           // HK.02.03/F.XXX/3751/2026
            $t->date('tanggal_sk')->nullable();
            $t->date('tanggal_lulus');                    // dicetak "dinyatakan lulus pada tanggal ..."
            $t->date('tanggal_ijazah')->nullable();       // "Manado, ..."
            $t->date('tanggal_wisuda')->nullable();
            $t->date('batas_verifikasi')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gelombang_yudisium');
        Schema::dropIfExists('penandatangan');
        Schema::dropIfExists('prodi');
        Schema::dropIfExists('jurusan');
        Schema::dropIfExists('perguruan_tinggi');
    }
};
