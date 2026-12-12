<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Naskah sumpah/janji profesi resmi: organisasi profesi, profesi per prodi, nomor & tanda tangan per acara. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisasi_profesi', function (Blueprint $t) {
            $t->id();
            $t->string('singkatan', 20)->unique();
            $t->string('nama', 200);
            $t->string('wakil_nama', 150)->nullable();
            $t->string('ttd_path')->nullable();
            $t->timestamps();
        });
        Schema::table('prodi', function (Blueprint $t) {
            $t->foreignId('organisasi_profesi_id')->nullable()->constrained('organisasi_profesi')->nullOnDelete();
            $t->string('sumpah_judul', 120)->nullable();
            $t->string('sumpah_profesi', 120)->nullable();
        });
        Schema::table('sumpah_acara', function (Blueprint $t) {
            $t->json('nomor_naskah')->nullable();
            $t->json('rohaniawan_ttd')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sumpah_acara', fn (Blueprint $t) => $t->dropColumn(['nomor_naskah', 'rohaniawan_ttd']));
        Schema::table('prodi', function (Blueprint $t) {
            $t->dropConstrainedForeignId('organisasi_profesi_id');
            $t->dropColumn(['sumpah_judul', 'sumpah_profesi']);
        });
        Schema::dropIfExists('organisasi_profesi');
    }
};
