<?php

namespace App\Services;

use App\Models\Prodi;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Template Excel calon yudisium / wisuda untuk admin jurusan (juga dipakai bagian akademik untuk lampiran SK).
 * Kolom sama dengan format "template" YudisiumImporter; kode prodi dibatasi ke jurusan pengunduh.
 */
class TemplateImporXlsx
{
    public const KOLOM = [
        'kode_prodi' => ['Kode prodi (5 digit)', 'Lihat sheet "Kode prodi"'],
        'nim' => ['NIM', 'Reguler 12 digit, RPL 11 digit'],
        'nama' => ['Nama lengkap', 'Sesuai KTP / ijazah terakhir'],
        'tempat_tanggal_lahir' => ['Tempat, tanggal lahir', 'Manado, 13 Januari 2004'],
        'jk' => ['L / P', 'Pilih dari daftar'],
        'agama' => ['Agama', 'Pilih dari daftar'],
        'ipk' => ['IPK', '3,75'],
        'predikat' => ['Predikat', 'Pujian / Sangat Memuaskan / Memuaskan'],
        'nik' => ['NIK (16 digit)', 'Sesuai KTP; boleh kosong, nanti diisi lulusan'],
        'pin' => ['PIN ijazah', 'Kosongkan; diisi bagian akademik'],
        'email' => ['Email aktif', 'nama@gmail.com'],
        'no_wa' => ['No. WhatsApp', '0812…'],
    ];

    public function buat(User $u): string
    {
        $prodi = Prodi::with('jurusan')
            ->when($u->terbatasJurusan(), fn ($q) => $q->where('jurusan_id', $u->jurusan_id))
            ->orderBy('urutan')->get();

        $x = new Spreadsheet;
        $x->getProperties()->setCreator('PANADA')->setTitle('Template calon yudisium / wisuda');

        // Sheet 1: data (baris 1 = header kunci yang dibaca sistem, keterangan di komentar sel; data mulai baris 2).
        $s = $x->getActiveSheet()->setTitle('Data');
        $kol = 'A';
        foreach (self::KOLOM as $kunci => [$label, $ket]) {
            $s->setCellValue("{$kol}1", $kunci);
            $s->getComment("{$kol}1")->setAuthor('PANADA')->getText()->createText("{$label}\n{$ket}");
            $s->getColumnDimension($kol)->setWidth(in_array($kunci, ['nama', 'tempat_tanggal_lahir', 'email'], true) ? 32 : 20);
            $s->getStyle("{$kol}2:{$kol}1000")->getNumberFormat()->setFormatCode('@');   // teks: NIM/NIK/WA tidak berubah jadi angka
            $kol++;
        }
        $akhir = chr(ord($kol) - 1);
        $s->getStyle("A1:{$akhir}1")->getFont()->setBold(true);
        $s->getStyle("A1:{$akhir}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9EFEC');
        $s->freezePane('A2');

        $daftar = fn (string $sel, string $isi) => $s->getCell($sel)->getDataValidation()
            ->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
            ->setShowErrorMessage(true)->setErrorTitle('Isian tidak dikenal')->setError('Pilih dari daftar.')->setFormula1($isi);
        foreach (range(2, 1000) as $b) {
            $daftar("E{$b}", '"L,P"');
            $daftar("F{$b}", '"Islam,Kristen,Katolik,Hindu,Buddha,Konghucu"');
            $daftar("A{$b}", "'Kode prodi'!\$A\$2:\$A\$".($prodi->count() + 1));
        }

        // Sheet 2: kode prodi jurusan pengunduh.
        $k = $x->createSheet()->setTitle('Kode prodi');
        $k->fromArray([['kode_prodi', 'Program studi', 'Kelas', 'Jurusan', 'Gelar']], null, 'A1');
        foreach ($prodi->values() as $i => $p) {
            $k->setCellValueExplicit('A'.($i + 2), (string) $p->kode_prodi, DataType::TYPE_STRING);
            $k->fromArray([[$p->nama_resmi, $p->kelas, $p->jurusan?->nama, $p->gelar]], null, 'B'.($i + 2));
        }
        $k->getStyle('A1:E1')->getFont()->setBold(true);
        foreach (['A' => 12, 'B' => 58, 'C' => 10, 'D' => 26, 'E' => 42] as $c => $w) {
            $k->getColumnDimension($c)->setWidth($w);
        }

        // Sheet 3: petunjuk.
        $t = $x->createSheet()->setTitle('Petunjuk');
        $t->getColumnDimension('A')->setWidth(110);
        foreach ([
            'TEMPLATE CALON YUDISIUM / WISUDA — PANADA Poltekkes Kemenkes Manado',
            '',
            '1. Isi sheet "Data" mulai baris 2, satu mahasiswa per baris. Jangan ubah atau hapus baris 1 (nama kolom yang dibaca sistem; arahkan kursor ke judul kolom untuk keterangan).',
            '2. Kode prodi dipilih dari daftar (sheet "Kode prodi"). Prodi RPL memakai kode yang sama; NIM RPL 11 digit.',
            '3. Tempat & tanggal lahir dalam satu sel: "Manado, 13 Januari 2004".',
            '4. NIK, NIM, dan nomor WhatsApp ditulis sebagai teks (kolom sudah diformat teks), jangan memakai tanda petik atau spasi di tengah.',
            '5. Kolom PIN dikosongkan; PIN diisi bagian akademik setelah terbit.',
            '6. Email dan nomor WhatsApp dipakai untuk pemberitahuan draft ijazah dan tracer study. Boleh kosong bila belum ada.',
            '',
            'Mengunggah: PANADA → Impor Yudisium → pilih gelombang berlabel "calon (SK belum terbit)" → pilih berkas → Impor.',
            'Baris bermasalah ditolak atau ditandai dan dapat diunduh untuk diperbaiki, lalu diunggah ulang (NIM yang sama diperbarui, bukan digandakan).',
            'Bagian akademik memeriksa data calon, lalu mengisi nomor SK & tanggal yudisium di Data Master. Draft ijazah baru dibuka setelah itu.',
        ] as $i => $baris) {
            $t->setCellValue('A'.($i + 1), $baris);
        }
        $t->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $t->getStyle('A1:A20')->getAlignment()->setWrapText(true);

        $x->setActiveSheetIndex(0);
        ob_start();
        (new Xlsx($x))->save('php://output');

        return (string) ob_get_clean();
    }
}
