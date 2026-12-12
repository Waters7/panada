<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lulusan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gelombang_id')->constrained('gelombang_yudisium');
            $t->foreignId('prodi_id')->constrained('prodi');
            $t->string('nim', 20)->unique();
            $t->string('nama');
            $t->string('tempat_lahir');
            $t->text('tanggal_lahir');                    // encrypted cast (tanggal)
            $t->text('nik')->nullable();                  // encrypted
            $t->string('nik_hash', 64)->nullable()->index();
            $t->text('pin')->nullable();                  // encrypted
            $t->string('pin_hash', 64)->nullable()->unique();
            $t->char('jk', 1)->nullable();
            $t->string('agama', 20)->nullable();
            $t->decimal('ipk', 3, 2)->nullable();
            $t->string('predikat')->nullable();
            $t->string('email')->nullable();
            $t->string('no_wa', 20)->nullable();
            $t->string('foto_path')->nullable();
            $t->boolean('tampilkan_tgl_lahir')->default(true);
            $t->unsignedTinyInteger('tahap')->default(0); // App\Enums\TahapIjazah
            $t->unsignedTinyInteger('kuota_draft')->default(2);
            $t->rememberToken();
            $t->timestamps();
            $t->index(['prodi_id', 'tahap']);
        });

        Schema::create('draft_tampilan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->unsignedTinyInteger('ke');
            $t->string('token', 64);
            $t->string('ip', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamp('dibuka_at');
            $t->unique(['lulusan_id', 'ke']);
        });

        Schema::create('verifikasi_lulusan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->boolean('nama_ok');
            $t->boolean('nim_ok');
            $t->boolean('ttl_ok');
            $t->json('koreksi')->nullable();              // {"ttl": {"benar": "...", "bukti": "path"}}
            $t->string('ttd_nama_path');
            $t->string('ttd_nim_path');
            $t->string('ttd_ttl_path');
            $t->timestamp('pernyataan_at');
            $t->string('kode_verifikasi', 20)->unique();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        Schema::create('verifikasi_jurusan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users');
            $t->enum('keputusan', ['setuju', 'kembalikan']);
            $t->text('catatan')->nullable();
            $t->timestamps();
        });

        Schema::create('masalah_ijazah', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->string('kategori');                       // NIM, data tidak sesuai, PIN, salah cetak, dokumen, administrasi, lainnya
            $t->text('catatan');
            $t->foreignId('penanggung_jawab_id')->nullable()->constrained('users');
            $t->date('target_selesai')->nullable();
            $t->enum('status', ['terbuka', 'selesai'])->default('terbuka');
            $t->foreignId('dibuka_oleh')->nullable()->constrained('users');
            $t->foreignId('diselesaikan_oleh')->nullable()->constrained('users');
            $t->text('catatan_selesai')->nullable();
            $t->timestamps();
            $t->index(['lulusan_id', 'status']);
        });

        Schema::create('riwayat_proses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->string('kejadian');
            $t->unsignedTinyInteger('tahap_dari')->nullable();
            $t->unsignedTinyInteger('tahap_ke')->nullable();
            $t->string('oleh_tipe', 20);                  // user | lulusan | sistem
            $t->unsignedBigInteger('oleh_id')->nullable();
            $t->string('oleh_nama')->nullable();
            $t->json('data')->nullable();                 // nilai lama/baru, keterangan
            $t->string('ip', 45)->nullable();
            $t->timestamp('terjadi_at');
            $t->index(['lulusan_id', 'terjadi_at']);
        });
    }

    public function down(): void
    {
        foreach (['riwayat_proses', 'masalah_ijazah', 'verifikasi_jurusan', 'verifikasi_lulusan', 'draft_tampilan', 'lulusan'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
