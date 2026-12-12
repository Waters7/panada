<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Judul tugas akhir (KTI / skripsi / laporan) diisi lulusan saat verifikasi draft; dimuat di buku alumni. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lulusan', fn (Blueprint $t) => $t->string('judul_tugas_akhir', 500)->nullable());
    }

    public function down(): void
    {
        Schema::table('lulusan', fn (Blueprint $t) => $t->dropColumn('judul_tugas_akhir'));
    }
};
