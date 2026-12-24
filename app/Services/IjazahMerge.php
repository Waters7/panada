<?php

namespace App\Services;

use App\Models\Lulusan;
use App\Models\Penandatangan;
use App\Models\PerguruanTinggi;
use App\Support\Tanggal;

/**
 * "Makro" gabung-data ijazah: pengganti mail merge Publisher.
 * Mengisi penanda template ({NAMA}, {PIN}, ...) dari data master + data lulusan.
 */
class IjazahMerge
{
    /** @return array<string, string|null> */
    public function data(Lulusan $l): array
    {
        $l->loadMissing('prodi.jurusan', 'gelombang');
        $pt = PerguruanTinggi::first();
        $p = $l->prodi;
        $g = $l->gelombang;
        $tglIjazah = $g->tanggal_ijazah;

        $direktur = $tglIjazah ? Penandatangan::aktif('direktur', null, $tglIjazah) : null;
        $kanan = $tglIjazah ? (Penandatangan::aktif('kajur', $p->jurusan_id, $tglIjazah)
            ?? Penandatangan::aktif('wadir_akademik', null, $tglIjazah)) : null;

        return [
            'PIN' => $l->pin,
            'KODE_PT' => $pt?->kode_pt,
            'KODE_PRODI' => $p->kode_prodi,
            'NAMA' => trim(preg_replace('/\s+/', ' ', $l->nama)),
            'NIM' => $l->nim,
            'TEMPAT_LAHIR' => $l->tempat_lahir,
            'TGL_LAHIR' => Tanggal::indo($l->tanggalLahir()),
            'TGL_LULUS' => $g->tanggal_sementara ? null : Tanggal::indo($g->tanggal_lulus),
            'PRODI_RESMI' => $p->nama_resmi,
            'GELAR' => $p->gelar,
            'KOTA' => $pt?->kota,
            'TGL_IJAZAH' => Tanggal::indo($tglIjazah),
            'JABATAN_KANAN' => $kanan?->jabatan === 'wadir_akademik'
                ? 'Wakil Direktur Bidang Akademik'
                : 'Ketua Jurusan '.$p->jurusan->nama,
            'NAMA_DIREKTUR' => $direktur?->nama_gelar,
            'NIP_DIREKTUR' => $direktur?->nip,
            'NAMA_KANAN' => $kanan?->nama_gelar,
            'NIP_KANAN' => $kanan?->nip,
        ];
    }

    /**
     * Alasan belum bisa dicetak, untuk ditampilkan per baris ("PIN kosong", ...).
     *
     * @return list<string>
     */
    public function kekurangan(Lulusan $l): array
    {
        $label = [
            'PIN' => 'PIN kosong', 'KODE_PRODI' => 'Kode prodi belum diisi', 'TGL_IJAZAH' => 'Tanggal ijazah belum diisi',
            'NAMA_DIREKTUR' => 'Direktur aktif tidak ditemukan', 'NAMA_KANAN' => 'Ketua jurusan aktif tidak ditemukan',
            'GELAR' => 'Gelar belum diisi', 'KODE_PT' => 'Data perguruan tinggi kosong',
        ];
        $alasan = [];
        foreach ($this->data($l) as $k => $v) {
            if (($v === null || $v === '') && isset($label[$k])) {
                $alasan[] = $label[$k];
            }
        }
        if ($l->pin && ! $l->pinValid()) {
            $alasan[] = 'PIN tidak valid';
        }
        if (! $l->nik) {
            $alasan[] = 'NIK belum valid';
        }
        if ($l->punyaMasalahTerbuka()) {
            $alasan[] = 'Ditandai bermasalah';
        }

        return $alasan;
    }
}
