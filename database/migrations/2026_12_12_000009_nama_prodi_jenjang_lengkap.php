<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Penulisan jenjang yang benar: "D3 …" → "Diploma Tiga …", "STr …" → "Sarjana Terapan (STr.) …". */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('prodi')->get(['id', 'nama_singkat']) as $p) {
            $baru = preg_replace(['/^D3\s+/', '/^STr\.?\s+/'], ['Diploma Tiga ', 'Sarjana Terapan (STr.) '], $p->nama_singkat);
            if ($baru !== $p->nama_singkat) {
                DB::table('prodi')->where('id', $p->id)->update(['nama_singkat' => $baru]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('prodi')->get(['id', 'nama_singkat']) as $p) {
            $lama = preg_replace(['/^Diploma Tiga\s+/', '/^Sarjana Terapan \(STr\.\)\s+/'], ['D3 ', 'STr '], $p->nama_singkat);
            DB::table('prodi')->where('id', $p->id)->update(['nama_singkat' => $lama]);
        }
    }
};
