<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_bantuan', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 16)->unique();
            $t->string('nama', 150);
            $t->string('nim', 30)->nullable()->index();
            $t->string('kategori', 40);
            $t->text('pesan');
            $t->string('no_wa', 20)->nullable();
            $t->string('email', 150)->nullable();
            $t->foreignId('lulusan_id')->nullable()->constrained('lulusan')->nullOnDelete();
            $t->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $t->foreignId('jurusan_id')->nullable()->constrained('jurusan')->nullOnDelete();
            $t->string('status', 12)->default('baru')->index();
            $t->text('tanggapan')->nullable();
            $t->foreignId('ditangani_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('selesai_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_bantuan');
    }
};
