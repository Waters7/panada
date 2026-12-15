<?php

use App\Support\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** NIK lengkap di Data Alumni untuk admin tracer (diisikan ke portal tracer SATUSEHAT). */
return new class extends Migration
{
    public function up(): void
    {
        HakAkses::pasang();   // membuat "alumni.nik"
        Role::findByName('admin_tracer', 'web')->givePermissionTo(['alumni.data', 'alumni.nik']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::findByName('admin_tracer', 'web')->revokePermissionTo('alumni.data');
    }
};
