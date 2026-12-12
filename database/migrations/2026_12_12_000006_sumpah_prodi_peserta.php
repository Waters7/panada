<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sumpah profesi (kerangka): prodi peserta & tahun lulus peserta per acara. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sumpah_acara', function (Blueprint $t) {
            $t->json('prodi_ids')->nullable()->after('rohaniawan');
            $t->unsignedSmallInteger('tahun_lulus')->nullable()->after('prodi_ids');
        });
    }

    public function down(): void
    {
        Schema::table('sumpah_acara', function (Blueprint $t) {
            $t->dropColumn(['prodi_ids', 'tahun_lulus']);
        });
    }
};
