<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lembar verifikasi wajib dicetak lulusan dan diserahkan ke admin jurusan sebelum disetujui. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verifikasi_lulusan', function (Blueprint $t) {
            $t->timestamp('lembar_diterima_at')->nullable()->after('kode_verifikasi');
            $t->foreignId('lembar_diterima_oleh')->nullable()->after('lembar_diterima_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('verifikasi_lulusan', function (Blueprint $t) {
            $t->dropConstrainedForeignId('lembar_diterima_oleh');
            $t->dropColumn('lembar_diterima_at');
        });
    }
};
