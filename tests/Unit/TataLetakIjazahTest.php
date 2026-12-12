<?php

use App\Support\TataLetakIjazah;

/*
 * Kunci tata letak: posisi draft & cetak (satu sumber TataLetakIjazah) harus sama persis
 * dengan tabel docs/FORMAT-CETAK.md bagian 1, termasuk blok tanda tangan.
 */
it('memakai posisi persis tabel FORMAT-CETAK untuk draft dan cetak', function () {
    $md = file_get_contents(dirname(__DIR__, 2).'/docs/FORMAT-CETAK.md');
    $bagian = substr($md, strpos($md, '## 1.'), strpos($md, '## 2.') - strpos($md, '## 1.'));

    // Baris tabel: | Unsur | x | y | huruf | isi |
    $spek = [];
    foreach (explode("\n", $bagian) as $baris) {
        $k = array_map('trim', explode('|', trim($baris, " |\r")));
        if (count($k) >= 4 && preg_match('/^(\d+(?:,\d+)?) tengah$/', $k[1], $mx) && preg_match('/^\d+(?:,\d+)?$/', $k[2])) {
            $spek[$k[0]] = [(float) str_replace(',', '.', $mx[1]), (float) str_replace(',', '.', $k[2]), $k[3]];
        }
    }
    expect($spek)->toHaveKeys(['Jabatan kiri', 'Nama Direktur', 'NIP Direktur', 'Kota & tanggal', 'Jabatan kanan', 'Nama Ketua Jurusan', 'NIP Ketua Jurusan', 'Nama lengkap']);

    $d = ['PIN' => '405025143012026100001', 'KODE_PT' => '405025', 'KODE_PRODI' => '14301', 'NAMA' => 'Nama Fiktif', 'NIM' => '711430122002',
        'TEMPAT_LAHIR' => 'Manado', 'TGL_LAHIR' => '1 Januari 2002', 'TGL_LULUS' => '7 Desember 2026', 'PRODI_RESMI' => 'Program Studi Fiktif',
        'GELAR' => 'Gelar Fiktif', 'KOTA' => 'Manado', 'TGL_IJAZAH' => '20 Januari 2027', 'JABATAN_KANAN' => 'Ketua Jurusan Fiktif',
        'NAMA_DIREKTUR' => 'Direktur Fiktif', 'NIP_DIREKTUR' => '1', 'NAMA_KANAN' => 'Kajur Fiktif', 'NIP_KANAN' => '2'];
    $cetak = TataLetakIjazah::unsur($d);
    $draft = TataLetakIjazah::unsur($d, draft: true);

    // Draft = cetak + nama PT pracetak saja; posisi isian identik.
    expect(array_slice($draft, 0, count($cetak)))->toBe($cetak)->and(count($draft))->toBe(count($cetak) + 1);

    $cari = fn (string $teks) => collect($cetak)->first(fn ($u) => $u['teks'] === $teks);
    $harap = [
        'Jabatan kiri' => 'Direktur', 'Nama Direktur' => 'Direktur Fiktif', 'NIP Direktur' => 'NIP. 1',
        'Kota & tanggal' => 'Manado, 20 Januari 2027', 'Jabatan kanan' => 'Ketua Jurusan Fiktif',
        'Nama Ketua Jurusan' => 'Kajur Fiktif', 'NIP Ketua Jurusan' => 'NIP. 2', 'Nama lengkap' => 'Nama Fiktif',
        'NIM' => 'NIM : 711430122002', 'Prodi' => 'Program Studi Fiktif', 'Gelar' => 'Gelar Fiktif',
    ];
    foreach ($harap as $unsur => $teks) {
        [$x, $y] = $spek[$unsur];
        $u = $cari($teks);
        expect($u)->not->toBeNull("unsur {$unsur} tidak ada")
            ->and([(float) $u['x'], (float) $u['y']])->toBe([$x, $y], "posisi {$unsur} menyimpang dari FORMAT-CETAK")
            ->and($u['rata'])->toBe('tengah');
    }

    $f = TataLetakIjazah::FOTO;
    expect([$f['x2'] - $f['x1'], $f['y2'] - $f['y1']])->toBe([30.0, 40.0]);
});
