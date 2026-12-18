<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Arsip berkas SK (yudisium, lulusan, wisuda, lainnya) per gelombang di Data Master. Berkas disimpan privat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_sk', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gelombang_id')->nullable()->constrained('gelombang_yudisium')->nullOnDelete();
            $t->string('jenis', 20);                     // yudisium | lulusan | wisuda | lainnya
            $t->string('nomor', 100);
            $t->date('tanggal');
            $t->string('perihal', 255);
            $t->string('path');
            $t->string('nama_berkas');
            $t->unsignedInteger('ukuran');
            $t->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_sk');
    }
};
