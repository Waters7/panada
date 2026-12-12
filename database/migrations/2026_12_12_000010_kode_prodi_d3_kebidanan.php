<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Kode prodi D3 Kebidanan dari SINTA (PT 405025): 15401. Hanya mengisi bila masih kosong. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('prodi')->whereNull('kode_prodi')
            ->whereIn('nama_singkat', ['Diploma Tiga Kebidanan', 'D3 Kebidanan'])
            ->update(['kode_prodi' => '15401']);
    }

    public function down(): void {}
};
