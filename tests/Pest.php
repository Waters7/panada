<?php

use App\Models\GelombangYudisium;
use App\Models\ImporYudisium;
use App\Models\Jurusan;
use App\Models\User;
use App\Services\YudisiumImporter;
use Tests\TestCase;

/*
 * Tes fitur memakai TestCase Laravel. RefreshDatabase dipasang per berkas
 * (uses(RefreshDatabase::class)) atau lewat trait di kelas PHPUnit.
 * Basis data tes: MySQL `panada_test` (lihat phpunit.xml).
 */
pest()->extend(TestCase::class)->in('Feature');

/** Petugas dengan 2FA aktif dan peran tertentu. */
function petugas(string $peran, ?string $jurusan = null): User
{
    $u = User::factory()->create([
        'jurusan_id' => $jurusan ? Jurusan::where('nama', $jurusan)->value('id') : null,
        'two_factor_confirmed_at' => now(),
    ]);
    $u->assignRole($peran);

    return $u;
}

function imporContoh(): ImporYudisium
{
    return app(YudisiumImporter::class)->impor(
        base_path('tests/fixtures/yudisium_contoh.xlsx'), 'yudisium_contoh.xlsx',
        GelombangYudisium::first(), petugas('admin_direktorat')
    );
}
