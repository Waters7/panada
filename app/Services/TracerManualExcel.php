<?php

namespace App\Services;

use App\Models\TracerManual;
use App\Models\User;
use App\Support\PilihanTracer;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use ZipArchive;

/**
 * Mengisi templat resmi SI-Poltekkes (templates/tracer_manual_template.xlsx) dengan isian manual.
 * Sel diisi langsung di XML supaya rumus pengecekan, daftar pilihan, dan kunci lembar tetap seperti aslinya.
 */
class TracerManualExcel
{
    public const MAKS = 2500;

    private const BARIS_AWAL = 8;

    /** @param  Collection<int, TracerManual>  $isian  Mengembalikan isi berkas .xlsx. */
    public function buat(Collection $isian, User $petugas): string
    {
        if ($isian->count() > self::MAKS) {
            throw new \RuntimeException('Satu berkas templat memuat paling banyak 2.500 alumni. Saring per tahun lulus dulu.');
        }

        $sel = [];
        foreach ($isian->values() as $i => $m) {
            $r = self::BARIS_AWAL + $i;
            foreach ($this->baris($m) as $kolom => $nilai) {
                $sel[$kolom.$r] = $nilai;
            }
        }

        $tmp = tempnam(sys_get_temp_dir(), 'trm');
        try {
            copy(base_path('templates/tracer_manual_template.xlsx'), $tmp);
            $zip = new ZipArchive;
            if ($zip->open($tmp) !== true) {
                throw new \RuntimeException('Templat tracer tidak bisa dibuka.');
            }
            $this->isi($zip, 'xl/worksheets/sheet1.xml', [
                'C5' => PilihanTracer::POLTEKKES,
                'C6' => $petugas->name,
                'C8' => (int) Date::PHPToExcel(now()->startOfDay()),
            ]);
            $this->isi($zip, 'xl/worksheets/sheet2.xml', $sel);
            // Rumus Status dihitung ulang saat berkas dibuka.
            $zip->addFromString('xl/workbook.xml', str_replace('<calcPr ', '<calcPr fullCalcOnLoad="1" ', $zip->getFromName('xl/workbook.xml')));
            $zip->close();

            return (string) file_get_contents($tmp);
        } finally {
            @unlink($tmp);
        }
    }

    /** @return array<string, string|int|null> kolom lembar Isian => nilai */
    private function baris(TracerManual $m): array
    {
        $ya = fn (?bool $v): ?string => $v === null ? null : ($v ? 'Ya' : 'Tidak');

        return [
            'C' => $m->nim,
            'D' => $m->nama,
            'E' => PilihanTracer::PRODI[$m->kode_prodi] ?? null,
            'F' => $ya($m->lanjut_studi),
            'G' => $ya($m->bekerja),
            'H' => $m->alasan_tidak_bekerja,
            'I' => $m->jenis_tempat_kerja,
            'J' => $ya($m->sesuai_profesi),
            'K' => $m->bidang,
            'L' => $m->jabatan,
            'M' => $m->instansi,
            'N' => $m->provinsi,
            'O' => $m->negara,
            'P' => $m->tgl_kerja_pertama ? (int) Date::PHPToExcel($m->tgl_kerja_pertama) : null,
            'Q' => $m->status_kepegawaian,
        ];
    }

    /** @param  array<string, string|int|null>  $sel */
    private function isi(ZipArchive $zip, string $berkas, array $sel): void
    {
        $sel = array_filter($sel, fn ($v) => $v !== null && $v !== '');
        $terisi = 0;
        $xml = preg_replace_callback('~<c r="([A-Z]+\d+)" s="(\d+)"/>~', function (array $c) use ($sel, &$terisi): string {
            if (! isset($sel[$c[1]])) {
                return $c[0];
            }
            $terisi++;
            $v = $sel[$c[1]];

            return is_int($v)
                ? "<c r=\"{$c[1]}\" s=\"{$c[2]}\"><v>{$v}</v></c>"
                : "<c r=\"{$c[1]}\" s=\"{$c[2]}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">".htmlspecialchars($v, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE).'</t></is></c>';
        }, (string) $zip->getFromName($berkas));

        if ($xml === null || $terisi !== count($sel)) {
            throw new \RuntimeException('Susunan templat tracer berubah: ada sel yang tidak ditemukan.');
        }
        $zip->addFromString($berkas, $xml);
    }
}
