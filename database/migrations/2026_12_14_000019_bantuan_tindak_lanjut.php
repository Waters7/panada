<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Riwayat tindak lanjut permintaan bantuan; setiap catatan terlihat oleh pelapor. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bantuan_tindak_lanjut', function (Blueprint $t) {
            $t->id();
            $t->foreignId('permintaan_bantuan_id')->constrained('permintaan_bantuan')->cascadeOnDelete();
            $t->string('status', 20);
            $t->text('catatan')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['permintaan_bantuan_id', 'created_at']);
        });

        // Tanggapan yang sudah ada menjadi entri pertama riwayat.
        foreach (DB::table('permintaan_bantuan')->whereNotNull('tanggapan')->get() as $p) {
            DB::table('bantuan_tindak_lanjut')->insert([
                'permintaan_bantuan_id' => $p->id, 'status' => $p->status, 'catatan' => $p->tanggapan,
                'user_id' => $p->ditangani_oleh, 'created_at' => $p->updated_at, 'updated_at' => $p->updated_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bantuan_tindak_lanjut');
    }
};
