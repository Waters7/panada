<?php

use App\Support\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Aplikasi lain yang boleh membaca data lewat /api/v1, dan catatan setiap pengambilan datanya. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('klien_integrasi', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100)->unique();
            $t->string('penanggung_jawab', 150);
            $t->string('token_hash', 64)->unique();      // sha256; token asli hanya tampil sekali
            $t->string('token_awal', 12);                // beberapa huruf awal untuk mengenali token
            $t->json('izin');
            $t->json('alamat_ip')->nullable();           // kosong = dari mana saja
            $t->boolean('aktif')->default(true);
            $t->date('kedaluwarsa_at')->nullable();
            $t->timestamp('terakhir_dipakai_at')->nullable();
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('log_integrasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('klien_id')->constrained('klien_integrasi')->cascadeOnDelete();
            $t->string('alamat', 255);
            $t->unsignedSmallInteger('kode_jawaban');
            $t->string('ip', 45)->nullable();
            $t->timestamp('terjadi_at')->index();
        });

        HakAkses::pasang();   // membuat integrasi.kelola (hanya super admin)
    }

    public function down(): void
    {
        Schema::dropIfExists('log_integrasi');
        Schema::dropIfExists('klien_integrasi');
    }
};
