<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Wadah tahun baru: gelombang dibuat sebelum tanggal yudisium ditetapkan (tanggal_lulus hanya perkiraan). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gelombang_yudisium', fn (Blueprint $t) => $t->boolean('tanggal_sementara')->default(false)->after('tanggal_lulus'));
    }

    public function down(): void
    {
        Schema::table('gelombang_yudisium', fn (Blueprint $t) => $t->dropColumn('tanggal_sementara'));
    }
};
