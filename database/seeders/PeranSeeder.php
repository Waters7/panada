<?php

namespace Database\Seeders;

use App\Support\HakAkses;
use Illuminate\Database\Seeder;

/** Peran petugas bawaan + katalog hak akses (App\Support\HakAkses). Lulusan memakai guard sendiri, bukan peran. */
class PeranSeeder extends Seeder
{
    public function run(): void
    {
        HakAkses::pasang();
    }
}
