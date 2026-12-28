<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Riwayat organisasi kemahasiswaan lulusan (BEM, MPM, HIMAJU, UKM), dikirim aplikasi BRUDEL lewat API. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_organisasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->string('organisasi', 200);
            $t->string('kategori', 80)->nullable();
            $t->string('peran', 80);                 // Anggota, Ketua, Sekretaris, …
            $t->string('divisi', 150)->nullable();
            $t->string('periode', 30)->nullable();
            $t->date('mulai')->nullable();
            $t->date('selesai')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_organisasi');
    }
};
