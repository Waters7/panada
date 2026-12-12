<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Verifikasi NIK oleh lulusan: sesuai | diisi (NIK sebelumnya kosong/tidak valid) | koreksi (usulan NIK lain, diperiksa jurusan). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verifikasi_lulusan', fn (Blueprint $t) => $t->string('nik_status', 10)->nullable()->after('ttl_ok'));
    }

    public function down(): void
    {
        Schema::table('verifikasi_lulusan', fn (Blueprint $t) => $t->dropColumn('nik_status'));
    }
};
