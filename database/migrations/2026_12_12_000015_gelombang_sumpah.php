<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Naskah sumprof per gelombang: tanggal pengambilan sumpah (bawaan = tanggal yudisium) & nomor naskah per organisasi profesi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gelombang_yudisium', function (Blueprint $t) {
            $t->date('tanggal_sumpah')->nullable();
            $t->json('nomor_sumpah')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gelombang_yudisium', fn (Blueprint $t) => $t->dropColumn(['tanggal_sumpah', 'nomor_sumpah']));
    }
};
