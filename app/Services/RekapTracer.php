<?php

namespace App\Services;

use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Pengingat;
use App\Models\Prodi;
use App\Models\TracerImport;
use App\Models\TracerJawaban;
use App\Models\TracerManual;
use App\Support\Normalisasi;
use App\Support\Tanggal;
use Illuminate\Support\Collection;

/**
 * Rekap tracer sesuai format "Rekap Tracer Lulusan" (SPEC Modul 3, aturan hitung):
 * baris per jurusan → prodi (label rekap di data master), jawaban yang menunggu konfirmasi tidak dihitung.
 */
class RekapTracer
{
    public const KOLOM = [
        'jml', 'isi_ya', 'isi_tidak', 'kerja_ya', 'kerja_tidak', 'fasy_ya', 'fasy_tidak',
        'tunggu_lt3', 'tunggu_3_6', 'tunggu_7_12', 'tunggu_gt12', 'tunggu_dikecualikan', 'tunggu_tanpa_tanggal',
        'luar_negeri', 'lanjut_studi',
    ];

    /** @return Collection<int, Lulusan> lulusan tahun itu (semua gelombang/SK). */
    public function lulusan(int $tahun): Collection
    {
        return Lulusan::with('prodi.jurusan', 'gelombang')
            ->whereHas('gelombang', fn ($q) => $q->whereYear('tanggal_lulus', $tahun))
            ->get();
    }

    /**
     * Jawaban terhitung per lulusan_id (akun ber-jawaban diutamakan). Lulusan tanpa jawaban di ekspor memakai isian
     * manual petugas (model yang tidak tersimpan); untuk cakupan lama hanya isian yang sudah ada pada tanggal itu.
     *
     * @return Collection<int, TracerJawaban>
     */
    public function jawaban(?TracerImport $impor, Collection $lulusan): Collection
    {
        $jawaban = $impor
            ? TracerJawaban::where('tracer_import_id', $impor->id)->terhitung()
                ->whereIn('lulusan_id', $lulusan->modelKeys())
                ->orderBy('ada_jawaban')->orderBy('id')->get()
                ->keyBy('lulusan_id')
            : collect();

        $lama = $impor && ! $impor->is(TracerImport::terbaru());
        TracerManual::whereIn('lulusan_id', $lulusan->modelKeys())
            ->when($lama, fn ($q) => $q->whereDate('created_at', '<=', $impor->cakupan_per->toDateString()))
            ->get()
            ->reject(fn (TracerManual $m) => $jawaban->get($m->lulusan_id)?->ada_jawaban)
            ->each(fn (TracerManual $m) => $jawaban->put($m->lulusan_id, $m->sebagaiJawaban()));

        return $jawaban;
    }

    /**
     * NIM yang sudah menjawab sendiri di SI-Poltekkes (ekspor mana pun), termasuk alumni di luar data lulusan PANADA.
     *
     * @param  iterable<string>  $nim
     * @return Collection<string, true> kunci 'n'.NIM (awalan huruf supaya tetap teks)
     */
    public function sudahDiPortal(iterable $nim): Collection
    {
        $nim = collect($nim)->filter()->map(fn ($n) => (string) $n)->unique();
        if ($nim->isEmpty()) {
            return collect();
        }

        $mentah = TracerJawaban::where('ada_jawaban', true)->whereIn('nim_mentah', $nim->concat($nim->map(fn ($n) => $n.'.0'))->all())->pluck('nim_mentah')
            ->map(fn ($n) => Normalisasi::nim($n));
        $cocok = Lulusan::whereIn('nim', $nim->all())->whereHas('tracer', fn ($q) => $q->terhitung()->where('ada_jawaban', true))->pluck('nim');

        return $mentah->concat($cocok)->unique()->mapWithKeys(fn ($n) => ['n'.$n => true]);
    }

    public static function labelJurusan(?string $nama): string
    {
        return config('panada.tracer.label_jurusan')[$nama] ?? mb_strtoupper((string) $nama);
    }

    /**
     * @return array{tahun: int, impor: ?TracerImport, baris: list<array>, total: array<string, int>, catatan: list<string>,
     *               perlu_konfirmasi: int, tak_cocok: int}
     */
    public function hitung(int $tahun, ?TracerImport $impor = null): array
    {
        $impor ??= TracerImport::terbaru();
        $lulusan = $this->lulusan($tahun);
        $jawaban = $this->jawaban($impor, $lulusan);

        // Kerangka baris: semua kelompok prodi rekap, urut sesuai data master.
        $baris = [];
        foreach (Prodi::with('jurusan')->whereNotNull('label_rekap_tracer')->orderBy('urutan')->get() as $p) {
            $kunci = $p->jurusan_id.'|'.$p->label_rekap_tracer;
            $baris[$kunci] ??= ['jurusan' => self::labelJurusan($p->jurusan->nama), 'prodi' => $p->label_rekap_tracer]
                + array_fill_keys(self::KOLOM, 0);
        }

        foreach ($lulusan as $l) {
            $kunci = $l->prodi->jurusan_id.'|'.($l->prodi->label_rekap_tracer ?? $l->prodi->nama_singkat);
            $b = &$baris[$kunci];
            $b ??= ['jurusan' => self::labelJurusan($l->prodi->jurusan->nama), 'prodi' => $l->prodi->nama_singkat] + array_fill_keys(self::KOLOM, 0);
            $b['jml']++;

            $j = $jawaban->get($l->id);
            if (! $j?->ada_jawaban) {
                $b['isi_tidak']++;
                unset($b);

                continue;
            }
            $b['isi_ya']++;
            if ($j->bekerja !== null) {
                $b[$j->bekerja ? 'kerja_ya' : 'kerja_tidak']++;
                if ($j->bekerja && $j->fasyankes()) {
                    $b['fasy_ya']++;
                    $b[self::kelompokTunggu($l->gelombang->tanggal_lulus, $j->tgl_kerja_pertama)]++;
                } else {
                    $b['fasy_tidak']++;
                }
            }
            $b['luar_negeri'] += (int) $j->luarNegeri();
            $b['lanjut_studi'] += (int) ($j->lanjut_studi === true);
            unset($b);
        }

        $baris = array_values($baris);
        $total = array_combine(self::KOLOM, array_map(fn ($k) => array_sum(array_column($baris, $k)), self::KOLOM));

        $semua = $impor ? TracerJawaban::where('tracer_import_id', $impor->id) : null;

        return [
            'tahun' => $tahun,
            'impor' => $impor,
            'baris' => $baris,
            'total' => $total,
            'catatan' => $this->catatan($tahun, $impor, $total, $lulusan, $jawaban->filter(fn ($j) => ! $j->exists)->count()),
            'perlu_konfirmasi' => $semua ? (clone $semua)->where('perlu_konfirmasi', true)->count() : 0,
            'tak_cocok' => $semua ? (clone $semua)->whereNull('lulusan_id')->where('ada_jawaban', true)->count() : 0,
        ];
    }

    /** Kelompok masa tunggu; tanggal kerja sebelum tanggal lulus dikecualikan (dicatat). */
    public static function kelompokTunggu(?\DateTimeInterface $lulus, ?\DateTimeInterface $kerja): string
    {
        if (! $lulus || ! $kerja) {
            return 'tunggu_tanpa_tanggal';
        }
        $hari = (int) round(($kerja->getTimestamp() - $lulus->getTimestamp()) / 86400);
        if ($hari < 0) {
            return 'tunggu_dikecualikan';
        }
        $bulan = $hari / 30.4375;

        return match (true) {
            $bulan < 3 => 'tunggu_lt3',
            $bulan <= 6 => 'tunggu_3_6',
            $bulan <= 12 => 'tunggu_7_12',
            default => 'tunggu_gt12',
        };
    }

    /** @return list<string> */
    private function catatan(int $tahun, ?TracerImport $impor, array $t, Collection $lulusan, int $diisikan): array
    {
        $c = [];
        $c[] = $impor ? 'Cakupan per '.Tanggal::indo($impor->cakupan_per).'.' : 'Belum ada data tracer yang diimpor.';
        $c[] = 'Persentase dihitung terhadap seluruh lulusan. Kolom pekerjaan dan pendidikan memakai jawaban tracer yang tersedia.';
        $c[] = 'Untuk status bekerja, TIDAK dihitung dari jawaban TIDAK. Lulusan tanpa jawaban dikecualikan dari hitungan pekerjaan.';
        $c[] = 'Fasyankes memakai jenis tempat kerja. TIDAK mencakup responden yang tidak bekerja atau bekerja di non-fasyankes.';
        $tunggu = 'Masa tunggu dihitung dari tanggal lulus hingga kerja pertama, khusus pekerja fasyankes.';
        if ($t['tunggu_dikecualikan']) {
            $tunggu .= " {$t['tunggu_dikecualikan']} dari {$t['fasy_ya']} pekerja fasyankes dikecualikan karena tanggal kerja mendahului tanggal lulus.";
        }
        if ($t['tunggu_tanpa_tanggal']) {
            $tunggu .= " {$t['tunggu_tanpa_tanggal']} pekerja fasyankes tidak mengisi tanggal kerja pertama.";
        }
        $c[] = $tunggu;
        $c[] = "Sudah mengisi berarti ada jawaban kuesioner untuk kelulusan {$tahun}. Akun tanpa jawaban dihitung belum mengisi.";
        if ($diisikan) {
            $c[] = "{$diisikan} jawaban diisikan petugas dari keterangan alumni (isi tracer manual), belum ada di ekspor.";
        }
        $manual = $impor ? TracerJawaban::where('tracer_import_id', $impor->id)->terhitung()->whereIn('cara_cocok', ['nama', 'manual'])->count() : 0;
        $c[] = 'Pencocokan memakai NIM SK.'.($manual ? " {$manual} entri diverifikasi manual melalui nama dan prodi." : '');
        $sk = GelombangYudisium::whereYear('tanggal_lulus', $tahun)->orderBy('tanggal_lulus')->get()
            ->map(fn ($g) => "{$g->nama} ({$g->nomor_sk}, ".Tanggal::indo($g->tanggal_lulus).', '.$lulusan->where('gelombang_id', $g->id)->count().' lulusan)');
        if ($sk->isNotEmpty()) {
            $c[] = 'SK yudisium: '.$sk->implode('; ').'.';
        }
        if ($impor) {
            $c[] = "Ekspor {$impor->nama_berkas}.";
        }

        return $c;
    }

    /** Lulusan tahun itu yang belum mengisi, dengan kontak terbaru. @return Collection<int, array> */
    public function belumMengisi(int $tahun, ?TracerImport $impor = null, ?int $prodiId = null): Collection
    {
        $impor ??= TracerImport::terbaru();
        $lulusan = $this->lulusan($tahun)->when($prodiId, fn ($c) => $c->where('prodi_id', $prodiId));
        $jawaban = $this->jawaban($impor, $lulusan);
        $belum = $lulusan->reject(fn ($l) => $jawaban->get($l->id)?->ada_jawaban);

        $kontakTracer = TracerJawaban::whereIn('lulusan_id', $belum->modelKeys())->orderBy('id')->get()->groupBy('lulusan_id');
        $diingatkan = Pengingat::whereIn('lulusan_id', $belum->modelKeys())
            ->selectRaw('lulusan_id, max(created_at) as terakhir')->groupBy('lulusan_id')->pluck('terakhir', 'lulusan_id');

        return $belum->sortBy(fn ($l) => sprintf('%05d %s', $l->prodi->urutan, $l->nama))->values()->map(function (Lulusan $l) use ($kontakTracer, $diingatkan, $jawaban) {
            $t = $kontakTracer->get($l->id, collect());
            $email = $l->email ?: $t->pluck('email')->filter()->last();
            $wa = $l->no_wa ?: $t->pluck('wa')->filter()->last();

            return [
                'lulusan' => $l,
                'email' => $email,
                'wa' => $wa,
                'email_valid' => Kontak::emailValid($email),
                'wa_valid' => Kontak::waValid($wa),
                'status' => $jawaban->has($l->id) ? 'Akun ada, kuesioner belum diisi' : 'Belum membuat akun',
                'diingatkan' => $diingatkan[$l->id] ?? null,
            ];
        });
    }

    /** Persentase pengisian lulusan tahun itu di setiap impor. @return list<array{impor: TracerImport, isi: int, jml: int}> */
    public function tren(int $tahun): array
    {
        $lulusan = $this->lulusan($tahun);

        return TracerImport::orderBy('cakupan_per')->orderBy('id')->get()->map(fn ($i) => [
            'impor' => $i,
            'isi' => $this->jawaban($i, $lulusan)->where('ada_jawaban', true)->count(),
            'jml' => $lulusan->count(),
        ])->all();
    }
}
