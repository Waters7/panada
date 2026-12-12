<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel pelengkap M1–M3:
 * - users.jurusan_id untuk admin jurusan (scope data)
 * - impor_yudisium: laporan setiap impor (masuk / ditolak / ditandai + baris bermasalah)
 * - reset_kuota: jejak penambahan kuota draft (SPEC "Skema database")
 * - lulusan.catatan_impor: tanda dari impor yang perlu dikonfirmasi admin
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('jurusan_id')->nullable()->after('email')->constrained('jurusan')->nullOnDelete();
        });

        Schema::table('lulusan', function (Blueprint $t) {
            $t->json('catatan_impor')->nullable()->after('kuota_draft');
            $t->timestamp('terakhir_masuk_at')->nullable()->after('catatan_impor');
        });

        Schema::create('impor_yudisium', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gelombang_id')->constrained('gelombang_yudisium');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('nama_berkas');
            $t->string('format', 20);                     // template | gelombang1
            $t->unsignedInteger('jumlah_baris')->default(0);
            $t->unsignedInteger('jumlah_masuk')->default(0);
            $t->unsignedInteger('jumlah_diperbarui')->default(0);
            $t->unsignedInteger('jumlah_ditolak')->default(0);
            $t->unsignedInteger('jumlah_ditandai')->default(0);
            $t->string('galat_berkas')->nullable();       // mis. "kolom bergeser": seluruh berkas ditolak
            $t->json('baris_bermasalah')->nullable();     // [{baris, nim, nama, status: ditolak|ditandai, alasan: [...], data: {...}}]
            $t->timestamps();
        });

        Schema::create('reset_kuota', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedTinyInteger('tambahan')->default(1);
            $t->text('alasan');
            $t->enum('status', ['diajukan', 'disetujui', 'ditolak'])->default('diajukan');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reset_kuota');
        Schema::dropIfExists('impor_yudisium');
        Schema::table('lulusan', fn (Blueprint $t) => $t->dropColumn(['catatan_impor', 'terakhir_masuk_at']));
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('jurusan_id'));
    }
};
