<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Format sumprof (rohaniwan, organisasi profesi, tanda tangan) disimpan per gelombang, agar naskah lama
 * tetap tercetak seperti aslinya walau tahun/tahap berikutnya memakai rohaniwan atau OP lain.
 * Gelombang ber-SK menerima salinan format bersama yang berlaku sekarang; gelombang mendatang dibiarkan kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gelombang_yudisium', fn (Blueprint $t) => $t->json('format_sumpah')->nullable());
        $this->isi();
    }

    /** Menyalin format bersama ke gelombang ber-SK (terpisah dari perubahan tabel agar bisa diuji). */
    public function isi(): void
    {
        $p = DB::table('pengaturan')->where('kunci', 'like', 'sumprof%')->pluck('nilai', 'kunci');
        if ($p->filter()->isEmpty()) {
            return;
        }
        $format = ['rohaniwan' => [], 'op' => [], 'prodi' => [], 'ttd_direktur' => $p['sumprof_ttd_direktur'] ?? null];
        foreach (['Islam', 'Kristen', 'Katolik', 'Hindu'] as $ag) {
            $format['rohaniwan'][$ag] = ['nama' => $p["sumprof_rohaniwan_{$ag}"] ?? null, 'ttd' => $p["sumprof_ttd_rohaniwan_{$ag}"] ?? null];
        }
        foreach (DB::table('organisasi_profesi')->get() as $o) {
            $format['op']["o{$o->id}"] = ['singkatan' => $o->singkatan, 'nama' => $o->nama, 'wakil' => $o->wakil_nama, 'ttd' => $o->ttd_path];
        }
        foreach (DB::table('prodi')->whereNotNull('organisasi_profesi_id')->get() as $x) {
            $format['prodi']["p{$x->id}"] = ['op' => "o{$x->organisasi_profesi_id}", 'judul' => $x->sumpah_judul, 'profesi' => $x->sumpah_profesi];
        }

        // Format bersama disusun dari naskah gelombang yang nomor suratnya sudah diisi; gelombang lain perlu dipastikan petugas.
        foreach (DB::table('gelombang_yudisium')->whereNotNull('nomor_sk')->where('tanggal_sementara', false)->get() as $g) {
            DB::table('gelombang_yudisium')->where('id', $g->id)->update(['format_sumpah' => json_encode($format + [
                'diperiksa' => $g->nomor_sumpah !== null, 'asal' => 'format bersama sebelum dipisah per gelombang'])]);
        }
    }

    public function down(): void
    {
        Schema::table('gelombang_yudisium', fn (Blueprint $t) => $t->dropColumn('format_sumpah'));
    }
};
