<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Email di kartu buku alumni; alumni bisa menyembunyikannya (seperti tanggal lahir). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lulusan', function (Blueprint $t) {
            $t->boolean('tampilkan_email')->default(true)->after('tampilkan_tgl_lahir');
        });
    }

    public function down(): void
    {
        Schema::table('lulusan', fn (Blueprint $t) => $t->dropColumn('tampilkan_email'));
    }
};
