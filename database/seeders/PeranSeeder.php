<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Lima peran petugas (SPEC "Peran dan hak akses"). Lulusan memakai guard sendiri, bukan peran. */
class PeranSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(User::PERAN) as $peran) {
            Role::findOrCreate($peran, 'web');
        }
    }
}
