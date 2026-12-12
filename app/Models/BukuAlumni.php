<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengaturan buku per angkatan (judul, sambutan direktur, terbit). Tanpa baris ini buku tetap dibuat dengan bawaan. */
class BukuAlumni extends Model
{
    protected $table = 'buku_alumni';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['terbit' => 'boolean'];
    }
}
