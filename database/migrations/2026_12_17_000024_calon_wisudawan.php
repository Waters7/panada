<?php

use App\Support\HakAkses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Calon wisudawan: diisi admin jurusan, divalidasi admin direktorat, baru menjadi lulusan setelah disetujui.
 * Admin jurusan tidak lagi mengimpor langsung ke data lulusan (hak impor.yudisium dicabut), agar validasi tidak terlewati.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calon_wisudawan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('prodi_id')->constrained('prodi');
            $t->string('nim', 20)->unique();
            $t->string('nama', 150);
            $t->string('tempat_lahir', 100)->nullable();
            $t->text('tanggal_lahir');                    // terenkripsi
            $t->text('nik')->nullable();                  // terenkripsi
            $t->char('jk', 1)->nullable();
            $t->string('agama', 20)->nullable();
            $t->decimal('ipk', 3, 2)->nullable();
            $t->string('predikat', 50)->nullable();
            $t->string('email', 120)->nullable();
            $t->string('no_wa', 20)->nullable();
            $t->string('judul_tugas_akhir', 500)->nullable();
            $t->string('status', 20)->default('draf')->index();
            $t->json('catatan_sistem')->nullable();       // catatan pembacaan Excel
            $t->string('catatan_validasi', 500)->nullable();
            $t->foreignId('diinput_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('diajukan_at')->nullable();
            $t->foreignId('divalidasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('divalidasi_at')->nullable();
            $t->foreignId('lulusan_id')->nullable()->constrained('lulusan')->nullOnDelete();
            $t->timestamps();
        });

        HakAkses::pasang();   // membuat calon.input & calon.validasi
        Role::findByName('admin_jurusan', 'web')->revokePermissionTo('impor.yudisium');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::findByName('admin_jurusan', 'web')->givePermissionTo('impor.yudisium');
        Schema::dropIfExists('calon_wisudawan');
    }
};
