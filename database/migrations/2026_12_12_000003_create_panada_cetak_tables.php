<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_printer', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->decimal('offset_x_mm', 5, 2)->default(0);
            $t->decimal('offset_y_mm', 5, 2)->default(0);
            $t->decimal('skala', 5, 4)->default(1);
            $t->timestamps();
        });

        Schema::create('cetak_batch', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gelombang_id')->nullable()->constrained('gelombang_yudisium');
            $t->foreignId('prodi_id')->nullable()->constrained('prodi');
            $t->foreignId('profil_printer_id')->nullable()->constrained('profil_printer');
            $t->foreignId('user_id')->constrained('users');
            $t->timestamps();
        });

        Schema::create('cetak_ijazah', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->foreignId('cetak_batch_id')->nullable()->constrained('cetak_batch');
            $t->unsignedTinyInteger('cetakan_ke')->default(1);
            $t->string('nomor_blanko')->nullable();
            $t->string('alasan_ulang')->nullable();
            $t->foreignId('disetujui_oleh')->nullable()->constrained('users'); // cetakan ke-3 dst.
            $t->foreignId('user_id')->constrained('users');
            $t->timestamp('dicetak_at');
        });

        Schema::create('tanda_terima_ijazah', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->foreignId('cetak_ijazah_id')->nullable()->constrained('cetak_ijazah');
            $t->enum('diisi_oleh', ['lulusan', 'admin']);
            $t->enum('cara', ['loket', 'wisuda']);
            $t->dateTime('diterima_at');                  // tanggal & jam diterima
            $t->string('alasan_koreksi_tanggal')->nullable();
            $t->enum('penerima', ['sendiri', 'wakil'])->default('sendiri');
            $t->string('nama_wakil')->nullable();
            $t->string('hubungan_wakil')->nullable();
            $t->string('hp_wakil', 20)->nullable();
            $t->string('surat_kuasa_path')->nullable();
            $t->string('ktp_wakil_path')->nullable();
            $t->string('acara_wisuda')->nullable();
            $t->string('bukti_wisuda_path')->nullable();  // daftar terima wisuda bertanda tangan
            $t->json('dokumen_diterima');                 // ["ijazah","transkrip","skpi"]
            $t->boolean('pemeriksaan_ok');
            $t->string('ttd_penerima_path')->nullable();  // tidak wajib bila cara = wisuda
            $t->string('ttd_petugas_path');
            $t->foreignId('petugas_id')->constrained('users');
            $t->string('foto_path')->nullable();
            $t->string('kode_qr', 20)->unique();
            $t->timestamps();
        });

        Schema::create('perbaikan_ijazah', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lulusan_id')->constrained('lulusan')->cascadeOnDelete();
            $t->text('pin_lama')->nullable();             // encrypted
            $t->text('pin_baru');                         // encrypted
            $t->string('pin_baru_hash', 64)->unique();
            $t->string('dasar');                          // permohonan pemilik / temuan verifikasi
            $t->json('baris');                            // [{"komponen":"tgl","tertulis":"38669","seharusnya":"13 November 2005"}]
            $t->unsignedTinyInteger('tahap')->default(0); // Diajukan, Dicetak, TTD Kajur, TTD Direktur, Siap diambil, Diserahkan
            $t->foreignId('diajukan_oleh')->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['perbaikan_ijazah', 'tanda_terima_ijazah', 'cetak_ijazah', 'cetak_batch', 'profil_printer'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
