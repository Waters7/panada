<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Petugas masuk dengan NIP; kata sandi awal = NIP dan wajib diganti saat pertama masuk. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('nip', 18)->nullable()->unique()->after('name');
            $t->boolean('wajib_ganti_sandi')->default(false)->after('password');
            $t->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['nip', 'wajib_ganti_sandi']);
        });
    }
};
