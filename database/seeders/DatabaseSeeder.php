<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([MasterSeeder::class, PeranSeeder::class, PetugasSeeder::class]);

        // Data fiktif hanya untuk uji coba lokal.
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
