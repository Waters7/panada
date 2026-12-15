<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Isian tanda terima dari HP lulusan (lewat tautan/QR). Belum mengubah tahap: tahap Diterima tetap hanya
 * terjadi saat petugas melengkapi dokumen, waktu, dan tanda tangan petugas di form tanda terima (aturan 5 & 7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengisian_tanda_terima', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->unique()->constrained('lulusan')->cascadeOnDelete();
            $t->enum('penerima', ['sendiri', 'wakil'])->default('sendiri');
            $t->string('nama_wakil')->nullable();
            $t->string('hubungan_wakil')->nullable();
            $t->string('hp_wakil', 20)->nullable();
            $t->string('surat_kuasa_path')->nullable();
            $t->string('ktp_wakil_path')->nullable();
            $t->string('ttd_penerima_path');
            $t->boolean('pemeriksaan_ok')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengisian_tanda_terima');
    }
};
