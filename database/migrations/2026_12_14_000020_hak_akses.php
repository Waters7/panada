<?php

use App\Support\HakAkses;
use Illuminate\Database\Migrations\Migration;

/** Pasang katalog hak akses + pemetaan bawaan ke peran (idempoten; tidak menimpa pengaturan yang sudah ada). */
return new class extends Migration
{
    public function up(): void
    {
        HakAkses::pasang();
    }

    public function down(): void
    {
        // Data hak akses dibiarkan; tabelnya milik migrasi spatie.
    }
};
