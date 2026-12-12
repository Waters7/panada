<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Draft ijazah baru dapat dibuka lulusan setelah admin menetapkan gelombang
     * (wisuda bisa 2× setahun) dan tanggal ijazahnya, lalu membuka draft.
     * Bawaan true agar gelombang yang sudah berjalan tidak tertutup.
     */
    public function up(): void
    {
        Schema::table('gelombang_yudisium', function (Blueprint $t) {
            $t->boolean('draft_dibuka')->default(true)->after('batas_verifikasi');
        });
    }

    public function down(): void
    {
        Schema::table('gelombang_yudisium', fn (Blueprint $t) => $t->dropColumn('draft_dibuka'));
    }
};
