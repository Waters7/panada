<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Mengisi templates/rekap_tracer_format.xlsx: angka per baris prodi (8–22) diganti,
 * rumus (F = D−E, TOTAL, REKAP HASIL, PERSENTASE) dibiarkan hidup. Sheet kedua = daftar belum mengisi.
 */
class RekapTracerExcel
{
    /** Kolom template → kunci rekap. F (TIDAK mengisi) memakai rumus =D−E. */
    private const KOLOM = [
        'D' => 'jml', 'E' => 'isi_ya', 'G' => 'kerja_ya', 'H' => 'kerja_tidak', 'I' => 'fasy_ya', 'J' => 'fasy_tidak',
        'K' => 'tunggu_lt3', 'L' => 'tunggu_3_6', 'M' => 'tunggu_7_12', 'N' => 'tunggu_gt12', 'O' => 'luar_negeri', 'P' => 'lanjut_studi',
    ];

    public function buat(array $rekap, iterable $belum): Spreadsheet
    {
        $buku = IOFactory::load(base_path('templates/rekap_tracer_format.xlsx'));
        $s = $buku->getSheetByName('REKAPAN');
        $tahun = $rekap['tahun'];

        $s->setCellValue('B3', "LULUSAN TAHUN {$tahun}");
        $s->setCellValue('B23', "TOTAL LULUSAN {$tahun}");

        // Cocokkan baris template dengan label jurusan (sel gabung di kolom B) + label prodi.
        $jurusan = null;
        $terisi = [];
        for ($r = 8; $r <= 22; $r++) {
            $jurusan = trim((string) $s->getCell("B{$r}")->getValue()) ?: $jurusan;
            $prodi = trim((string) $s->getCell("C{$r}")->getValue());
            $b = collect($rekap['baris'])->first(fn ($b) => $b['jurusan'] === $jurusan && $b['prodi'] === $prodi);
            foreach (self::KOLOM as $kol => $kunci) {
                $s->setCellValue("{$kol}{$r}", $b[$kunci] ?? 0);
            }
            $s->setCellValue("F{$r}", "=D{$r}-E{$r}");
            if ($b) {
                $terisi[] = $b['jurusan'].'|'.$b['prodi'];
            }
        }

        // Catatan B28:B36 (sel gabung B:P).
        for ($r = 28; $r <= 36; $r++) {
            $s->setCellValue("B{$r}", $rekap['catatan'][$r - 28] ?? null);
        }
        $lain = collect($rekap['baris'])->reject(fn ($b) => in_array($b['jurusan'].'|'.$b['prodi'], $terisi, true) || ! $b['jml']);
        if ($lain->isNotEmpty()) {
            $s->setCellValue('B37', 'Prodi belum ada di format rekap: '.$lain->map(fn ($b) => "{$b['jurusan']} {$b['prodi']} ({$b['jml']} lulusan)")->implode(', ').'.');
        }

        $this->isiBelum($buku->createSheet(), $belum);
        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    /** Buku berisi daftar belum mengisi saja (tab Belum mengisi, sesuai saringan). */
    public function belum(iterable $belum): Spreadsheet
    {
        $buku = new Spreadsheet;
        $this->isiBelum($buku->getActiveSheet(), $belum);

        return $buku;
    }

    private function isiBelum(Worksheet $d, iterable $belum): void
    {
        $d->setTitle('BELUM MENGISI');
        $d->fromArray(['No', 'Jurusan', 'Prodi', 'NIM', 'Nama', 'Gelombang', 'Email', 'WA', 'Status tracer', 'Kontak perlu diperbarui', 'Terakhir diingatkan'], null, 'A1');
        $d->getStyle('A1:K1')->getFont()->setBold(true);
        $d->getStyle('A1:K1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EDEDED');
        $r = 2;
        foreach ($belum as $x) {
            $l = $x['lulusan'];
            $d->setCellValue("A{$r}", $r - 1);
            // Teks eksplisit: NIM/nomor HP tetap utuh dan isian dari tracer tidak pernah dibaca sebagai rumus.
            foreach ([
                'B' => RekapTracer::labelJurusan($l->prodi->jurusan->nama), 'C' => $l->prodi->nama_singkat, 'D' => $l->nim, 'E' => $l->nama, 'F' => $l->gelombang->label(),
                'G' => $x['email'], 'H' => $x['wa'], 'I' => $x['status'],
                'J' => implode(', ', array_keys(array_filter(['email' => ! $x['email_valid'], 'WA' => ! $x['wa_valid']]))) ?: '-',
                'K' => $x['diingatkan'] ?: '-',
            ] as $kol => $isi) {
                $d->setCellValueExplicit("{$kol}{$r}", (string) $isi, DataType::TYPE_STRING);
            }
            $r++;
        }
        foreach (range('A', 'K') as $k) {
            $d->getColumnDimension($k)->setAutoSize(true);
        }
        $d->freezePane('A2');
        $d->setAutoFilter('A1:K'.max(1, $r - 1));
    }

    public function simpanKe(Spreadsheet $buku, string $path): void
    {
        $w = IOFactory::createWriter($buku, 'Xlsx');
        $w->setPreCalculateFormulas(false);
        $w->save($path);
    }
}
