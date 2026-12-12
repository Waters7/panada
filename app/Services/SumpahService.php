<?php

namespace App\Services;

use App\Models\Lulusan;
use App\Models\SumpahAcara;
use App\Support\Tanggal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use PhpOffice\PhpWord\TemplateProcessor;

/**
 * Sumpah profesi (kerangka SPEC Modul 4): peserta otomatis dari prodi wajib sumpah, dikelompokkan per agama;
 * dokumen dari templat .docx yang diunggah (format resmi menyusul), daftar hadir & kartu QR bawaan.
 */
class SumpahService
{
    public const DOKUMEN = [
        'naskah' => 'Naskah sumpah (per agama)',
        'berita_acara' => 'Berita acara',
        'sertifikat' => 'Sertifikat / piagam sumpah (per peserta)',
    ];

    public const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

    /** Tambahkan lulusan prodi peserta (tahun lulus acara) yang belum terdaftar. */
    public function isiPeserta(SumpahAcara $a): int
    {
        $ada = $a->peserta()->pluck('lulusan_id')->all();
        $baru = Lulusan::whereIn('prodi_id', $a->prodi_ids ?: [])
            ->when($a->tahun_lulus, fn ($q) => $q->whereHas('gelombang', fn ($g) => $g->whereYear('tanggal_lulus', $a->tahun_lulus)))
            ->whereNotIn('id', $ada)->pluck('id');
        foreach ($baru as $id) {
            $a->peserta()->create(['lulusan_id' => $id]);
        }

        return $baru->count();
    }

    /** @return Collection<string, Collection> peserta per agama (urut nama). */
    public function perAgama(SumpahAcara $a): Collection
    {
        return $a->peserta()->with('lulusan.prodi')->get()
            ->sortBy(fn ($p) => $p->lulusan->nama)
            ->groupBy(fn ($p) => $p->lulusan->agama ?: 'Belum diisi')
            ->sortKeys();
    }

    public static function pathTemplat(string $jenis): string
    {
        return "sumpah/templat/{$jenis}.docx";
    }

    public function adaTemplat(string $jenis): bool
    {
        return Storage::disk('local')->exists(self::pathTemplat($jenis));
    }

    /** Nilai makro gabung-data: ${NAMA}, ${NIM}, ${PRODI}, ${AGAMA}, ${ACARA}, ${TANGGAL}, ${WAKTU}, ${TEMPAT}, ${PEJABAT}, ${ROHANIAWAN}, ${JUMLAH}. */
    public function makro(SumpahAcara $a, ?Lulusan $l = null, ?string $agama = null): array
    {
        $agama ??= $l?->agama;

        return [
            'ACARA' => $a->nama,
            'TANGGAL' => Tanggal::indo($a->waktu),
            'WAKTU' => $a->waktu->format('H.i').' WITA',
            'TEMPAT' => $a->tempat,
            'PEJABAT' => $a->pejabat,
            'AGAMA' => $agama ?? '',
            'ROHANIAWAN' => $agama ? ($a->rohaniawan[$agama] ?? '') : '',
            'JUMLAH' => (string) $a->peserta()->count(),
            'NAMA' => $l?->nama ?? '',
            'NIM' => $l?->nim ?? '',
            'PRODI' => $l?->prodi?->nama_resmi ?? '',
        ];
    }

    /** Dokumen dari templat; sertifikat = satu dokumen per peserta digabung lewat blok ${PESERTA}…${/PESERTA} bila ada. */
    public function dokumen(SumpahAcara $a, string $jenis, ?string $agama = null): string
    {
        abort_unless($this->adaTemplat($jenis), 404, 'Templat belum diunggah.');
        $t = new TemplateProcessor(Storage::disk('local')->path(self::pathTemplat($jenis)));
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1);

        if ($jenis === 'sertifikat') {
            $peserta = $a->peserta()->with('lulusan.prodi')->get()->sortBy(fn ($p) => $p->lulusan->nama)->values();
            $blok = $peserta->map(fn ($p) => array_map($esc, $this->makro($a, $p->lulusan)))->all();
            if (in_array('PESERTA', $t->getVariables(), true)) {
                $t->cloneBlock('PESERTA', 0, true, false, $blok);
            }
            foreach ($this->makro($a) as $k => $v) {
                $t->setValue($k, $esc($v));
            }
        } else {
            foreach ($this->makro($a, null, $agama) as $k => $v) {
                $t->setValue($k, $esc($v));
            }
        }
        $keluar = tempnam(sys_get_temp_dir(), 'smp');
        $t->saveAs($keluar);
        $isi = file_get_contents($keluar);
        @unlink($keluar);

        return $isi;
    }

    /** Daftar hadir A4 per agama (bawaan sampai format resmi ada). */
    public function daftarHadir(SumpahAcara $a): string
    {
        return $this->pdf('pdf.sumpah-daftar-hadir', ['a' => $a, 'kelompok' => $this->perAgama($a)], "Daftar Hadir {$a->nama}");
    }

    /** Kartu peserta dengan QR untuk dipindai petugas di lokasi (menandai hadir). */
    public function kartuQr(SumpahAcara $a): string
    {
        $peserta = $a->peserta()->with('lulusan.prodi')->get()->sortBy(fn ($p) => $p->lulusan->nama)->values();

        return $this->pdf('pdf.sumpah-kartu', ['a' => $a, 'peserta' => $peserta], "Kartu Peserta {$a->nama}");
    }

    private function pdf(string $view, array $data, string $judul): string
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $m = new Mpdf(['format' => 'A4', 'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 15, 'margin_bottom' => 15, 'tempDir' => $tmp, 'default_font' => 'dejavusans']);
        $m->SetTitle($judul);
        $m->WriteHTML(view($view, $data)->render());

        return $m->Output('', 'S');
    }
}
