<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gelombang_yudisium', function (Blueprint $t) {
            // null = belum ada proses sumpah profesi untuk gelombang ini
            $t->unsignedTinyInteger('tahap_sumprof')->nullable()->after('draft_dibuka');
        });
    }

    public function down(): void
    {
        Schema::table('gelombang_yudisium', fn (Blueprint $t) => $t->dropColumn('tahap_sumprof'));
    }
};
