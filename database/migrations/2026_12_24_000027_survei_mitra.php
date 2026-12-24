<?php

use App\Support\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Survei kepuasan institusi mitra luar negeri terhadap mahasiswa magang dan lulusan (diisi instansi tanpa akun). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survei_mitra', function (Blueprint $t) {
            $t->id();
            $t->uuid('kunci')->unique();                 // dibuat saat form dibuka; mencegah kiriman ganda
            $t->string('bahasa', 2);                     // id | en | ja: bahasa formulir saat diisi
            $t->string('kategori', 10)->index();         // magang | lulusan
            $t->string('institusi', 150);
            $t->string('negara', 80);
            $t->string('responden', 150)->nullable();
            $t->string('jabatan', 120);
            $t->string('email', 150)->nullable();
            $t->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();   // null = beberapa prodi
            $t->string('periode', 100);                  // periode magang atau tahun mulai bekerja
            $t->unsignedSmallInteger('jumlah_dinilai');
            $t->json('skor');                            // {"1": 5, …, "12": null}; null = N/A
            $t->text('keunggulan')->nullable();
            $t->text('perlu_ditingkatkan')->nullable();
            $t->string('bersedia', 10);                  // ya | mungkin | tidak
            $t->text('saran')->nullable();
            $t->timestamps();
        });

        HakAkses::pasang();   // survei.lihat, survei.kelola
    }

    public function down(): void
    {
        Schema::dropIfExists('survei_mitra');
    }
};
