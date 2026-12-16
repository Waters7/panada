<?php

namespace App\Services;

use App\Enums\TahapIjazah;
use App\Models\GelombangYudisium;
use App\Models\ImporYudisium;
use App\Models\Lulusan;
use App\Models\PerguruanTinggi;
use App\Models\Prodi;
use App\Models\User;
use App\Rules\PinIjazah;
use App\Support\Normalisasi;
use App\Support\Tanggal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Impor data yudisium (docs/DATA-FORMATS.md):
 *  (a) template Excel PANADA: kode_prodi, nim, nama, tempat_tanggal_lahir, jk, agama, ipk, predikat, nik, pin
 *  (b) Excel ijazah per prodi format Gelombang 1 (header diawali "NO").
 *
 * Tidak ada baris bermasalah yang disimpan diam-diam (aturan 10):
 *  - ditolak  : tidak disimpan, alasan tercatat di laporan
 *  - ditandai : disimpan, alasan tercatat di laporan + lulusan.catatan_impor; yang menyangkut data ijazah
 *               dibuka sebagai masalah_ijazah sehingga menahan tahap Siap cetak.
 */
class YudisiumImporter
{
    private const KOLOM_TEMPLATE = ['kode_prodi', 'nim', 'nama', 'tempat_tanggal_lahir', 'jk', 'agama', 'ipk', 'predikat', 'nik', 'pin', 'email', 'no_wa'];

    private const KOLOM_GEL1 = [
        'pin' => 'pin', 'no pokok ps' => 'kode_prodi', 'nim' => 'nim', 'nama mahasiswa' => 'nama',
        'tempat lahir' => 'tempat_lahir', 'tanggal lahir' => 'tanggal_lahir', 'nik' => 'nik',
        'jenis kelamin' => 'jk', 'agama' => 'agama', 'ipk' => 'ipk', 'predikat' => 'predikat',
    ];

    /** @var Collection<int, Prodi> */
    private Collection $prodi;

    private string $kodePt;

    /** Admin jurusan hanya boleh mengimpor prodi jurusannya (SPEC: "Import … Jurusannya"). */
    private ?int $jurusanId = null;

    public function impor(string $path, string $namaBerkas, GelombangYudisium $gelombang, ?User $user = null): ImporYudisium
    {
        $this->jurusanId = $user?->terbatasJurusan() ? (int) $user->jurusan_id : null;
        $this->prodi = Prodi::all();
        $this->kodePt = PerguruanTinggi::first()?->kode_pt ?? config('panada.kode_pt');

        $baris = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);
        [$format, $barisHeader, $peta] = $this->kenaliFormat($baris);

        $laporan = new ImporYudisium([
            'gelombang_id' => $gelombang->id,
            'user_id' => $user?->id,
            'nama_berkas' => $namaBerkas,
            'format' => $format ?? 'tidak dikenal',
        ]);

        if ($format === null) {
            $laporan->galat_berkas = 'Format berkas tidak dikenali. Pakai template impor PANADA atau Excel ijazah format Gelombang 1 (header diawali NO).';
            $laporan->save();

            return $laporan;
        }

        $data = [];
        foreach (array_slice($baris, $barisHeader + 1, null, true) as $i => $sel) {
            $r = [];
            foreach ($peta as $idx => $kunci) {
                $r[$kunci] = $sel[$idx] ?? null;
            }
            if (blank($r['nim'] ?? null) && blank($r['nama'] ?? null)) {
                continue;
            }
            $data[$i + 1] = $r;
        }
        $laporan->jumlah_baris = count($data);

        // Format Gelombang 1: kolom NIK berisi L/P = kolom bergeser → seluruh berkas ditolak.
        if ($format === 'gelombang1') {
            foreach ($data as $no => $r) {
                if (Normalisasi::kolomNikBergeser($r['nik'] ?? null)) {
                    $laporan->galat_berkas = "Kolom bergeser: kolom NIK berisi jenis kelamin (baris {$no}). Perbaiki susunan kolom lalu unggah ulang.";
                    $laporan->jumlah_ditolak = count($data);
                    $laporan->save();

                    return $laporan;
                }
            }
        }

        $bermasalah = [];
        $nimTerlihat = [];
        $oleh = $user ? $user->pelaku() : ['tipe' => 'sistem', 'nama' => 'Impor'];

        foreach ($data as $no => $r) {
            $hasil = $this->olahBaris($r, $format, $gelombang, $nimTerlihat);
            $nimTerlihat[$hasil['nim']] = true;

            if ($hasil['tolak']) {
                $laporan->jumlah_ditolak++;
                $bermasalah[] = $this->catatanBaris($no, $r, $hasil, 'ditolak');

                continue;
            }

            $baru = DB::transaction(fn () => $this->simpan($hasil, $gelombang, $laporan, $oleh));
            $baru ? $laporan->jumlah_masuk++ : $laporan->jumlah_diperbarui++;

            if ($hasil['tanda']) {
                $laporan->jumlah_ditandai++;
                $bermasalah[] = $this->catatanBaris($no, $r, $hasil, 'ditandai');
            }
        }

        $laporan->baris_bermasalah = $bermasalah;
        $laporan->save();

        return $laporan;
    }

    /**
     * Membaca Excel template calon wisudawan TANPA menyimpan ke data lulusan; aturan pemeriksaan baris sama dengan impor.
     *
     * @return array{galat: ?string, baris: array<int, array<string, mixed>>} nomor baris Excel => hasil olahBaris
     */
    public function bacaCalon(string $path, User $user): array
    {
        $this->jurusanId = $user->terbatasJurusan() ? (int) $user->jurusan_id : null;
        $this->prodi = Prodi::all();
        $sel = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);
        [$format, $barisHeader, $peta] = $this->kenaliFormat($sel);
        if ($format !== 'template') {
            return ['galat' => 'Format berkas tidak dikenali. Pakai template calon dari PANADA dan jangan ubah baris judul kolom.', 'baris' => []];
        }

        $gel = new GelombangYudisium(['tanggal_lulus' => today()]);
        $hasil = $terlihat = [];
        foreach (array_slice($sel, $barisHeader + 1, null, true) as $i => $isi) {
            $r = [];
            foreach ($peta as $idx => $kunci) {
                $r[$kunci] = $isi[$idx] ?? null;
            }
            if (blank($r['nim'] ?? null) && blank($r['nama'] ?? null)) {
                continue;
            }
            unset($r['pin']);   // PIN tidak diisi pada tahap calon
            $b = $this->olahBaris($r, $format, $gel, $terlihat);
            $terlihat[$b['nim']] = true;
            $hasil[$i + 1] = $b;
        }

        return ['galat' => $hasil ? null : 'Tidak ada data di sheet pertama. Isi sheet Data mulai baris 2.', 'baris' => $hasil];
    }

    /** @return array{0: ?string, 1: int, 2: array<int, string>} */
    private function kenaliFormat(array $baris): array
    {
        foreach (array_slice($baris, 0, 15, true) as $i => $sel) {
            $kecil = array_map(fn ($v) => strtolower(trim(preg_replace('/\s+/', ' ', (string) $v))), $sel);

            if (in_array('kode_prodi', $kecil, true) && in_array('nim', $kecil, true)) {
                $peta = array_filter(array_map(fn ($k) => in_array($k, self::KOLOM_TEMPLATE, true) ? $k : null, $kecil));

                return ['template', $i, $peta];
            }
            if (($kecil[0] ?? '') === 'no' && in_array('nama mahasiswa', $kecil, true)) {
                $peta = array_filter(array_map(fn ($k) => self::KOLOM_GEL1[$k] ?? null, $kecil));

                return ['gelombang1', $i, $peta];
            }
        }

        return [null, 0, []];
    }

    /**
     * @param  array<string, true>  $nimTerlihat
     * @return array<string, mixed>
     */
    private function olahBaris(array $r, string $format, GelombangYudisium $g, array $nimTerlihat): array
    {
        $tolak = [];
        $tanda = [];      // [alasan, kategori masalah|null]

        $nim = Normalisasi::nim($r['nim'] ?? '');
        $nama = trim(preg_replace('/\s+/', ' ', (string) ($r['nama'] ?? '')));
        $kode = Normalisasi::nim($r['kode_prodi'] ?? '');

        if ($nim === '') {
            $tolak[] = 'NIM kosong';
        } elseif (isset($nimTerlihat[$nim])) {
            $tolak[] = 'NIM ganda di berkas';
        }
        if ($nama === '') {
            $tolak[] = 'Nama kosong';
        }

        $prodi = $this->pilihProdi($kode, $nim);
        if (! $prodi) {
            $tolak[] = "Kode prodi \"{$kode}\" tidak dikenal di data master";
        } elseif ($this->jurusanId && $prodi->jurusan_id !== $this->jurusanId) {
            $tolak[] = 'Prodi di luar jurusan Anda';
        }

        // Tempat & tanggal lahir
        if ($format === 'template') {
            $mentah = (string) ($r['tempat_tanggal_lahir'] ?? '');
            if (Tanggal::dariSerialExcel(trim($mentah))) {
                $tempat = '';
                $tgl = Tanggal::dariSerialExcel(trim($mentah));
                $tanda[] = ['TTL berupa angka serial Excel ('.trim($mentah).' → '.Tanggal::indo($tgl).'), tempat lahir kosong: konfirmasi', 'Data tidak sesuai KTP/ijazah lama'];
            } else {
                ['tempat' => $tempat, 'tanggal' => $tgl] = Tanggal::pisahTtl($mentah);
            }
        } else {
            $tempat = trim((string) ($r['tempat_lahir'] ?? ''));
            $mentahTgl = $r['tanggal_lahir'] ?? null;
            $tgl = Tanggal::baca($mentahTgl);
            if ($tgl && Tanggal::dariSerialExcel(trim((string) $mentahTgl))) {
                $tanda[] = ['Tanggal lahir berupa angka serial Excel ('.$mentahTgl.' → '.Tanggal::indo($tgl).'): konfirmasi', 'Data tidak sesuai KTP/ijazah lama'];
            }
        }
        if (! $tgl) {
            $tolak[] = 'Tanggal lahir tidak terbaca';
        }

        if ($prodi && $nim !== '') {
            $pola = config('panada.pola_nim.'.($prodi->kelas === 'RPL' ? 'rpl' : 'reguler'));
            if (! preg_match($pola, $nim)) {
                $tanda[] = ['Periksa NIM: '.strlen($nim).' digit, tidak sesuai pola prodi/kelas', 'NIM/NIK bermasalah'];
            }
        }

        if ($tgl && $g->tanggal_lulus) {
            $umur = $tgl->diffInYears($g->tanggal_lulus);
            $batas = config('panada.umur_lulus');
            if ($tgl->gt($g->tanggal_lulus) || $umur < $batas['min'] || $umur > $batas['maks']) {
                $tanda[] = ['Tahun lahir tidak wajar: umur saat lulus '.(int) floor($umur).' tahun', 'Data tidak sesuai KTP/ijazah lama'];
            }
        }

        $jk = Normalisasi::jk($r['jk'] ?? null);
        if (! $jk && filled($r['jk'] ?? null)) {
            $tanda[] = ['Jenis kelamin tidak baku: "'.$r['jk'].'"', null];
        }
        $agama = Normalisasi::agama($r['agama'] ?? null);
        if (! $agama && filled($r['agama'] ?? null)) {
            $tanda[] = ['Agama tidak baku: "'.$r['agama'].'"', null];
        }
        $ipk = Normalisasi::ipk($r['ipk'] ?? null);
        if ($ipk === null && filled($r['ipk'] ?? null)) {
            $tanda[] = ['IPK tidak terbaca: "'.$r['ipk'].'"', null];
        }

        $nikMentah = $r['nik'] ?? null;
        $nik = Normalisasi::nik($nikMentah);
        if (Normalisasi::kolomNikBergeser($nikMentah)) {
            $tolak[] = 'Kolom bergeser: kolom NIK berisi jenis kelamin';
        } elseif (! $nik && filled($nikMentah)) {
            $tanda[] = ['NIK bukan 16 digit', 'NIM/NIK bermasalah'];
        }

        $pinMentah = trim((string) ($r['pin'] ?? ''));
        $pin = Normalisasi::pin($pinMentah);
        if ($pinMentah !== '' && $pin === null) {
            $tanda[] = ["PIN berupa teks (\"{$pinMentah}\"), disimpan kosong", null];
        }
        if ($pin !== null && $prodi) {
            $v = Validator::make(['pin' => $pin], ['pin' => [new PinIjazah($this->kodePt, (string) $prodi->kode_prodi, (int) $g->tanggal_lulus->format('Y'))]]);
            if ($v->fails()) {
                $tolak[] = $v->errors()->first('pin');
            } else {
                $pemilik = Lulusan::cariPin($pin);
                if ($pemilik && $pemilik->nim !== $nim) {
                    $tolak[] = "PIN sudah dipakai NIM {$pemilik->nim}";
                }
            }
        }

        // Kontak (template calon): tidak valid → ditandai tanpa membuka masalah; kosong → kontak lama dipertahankan.
        $email = filled($r['email'] ?? null) ? strtolower(trim((string) $r['email'])) : null;
        if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $tanda[] = ["Email tidak valid ({$email}), tidak disimpan", null];
            $email = null;
        }
        $wa = null;
        if (filled($r['no_wa'] ?? null) && ! ($wa = Normalisasi::wa($r['no_wa']))) {
            $tanda[] = ['Nomor WhatsApp tidak valid, tidak disimpan', null];
        }

        return [
            'tolak' => $tolak,
            'tanda' => $tanda,
            'kontak' => array_filter(['email' => $email, 'no_wa' => $wa]),
            'nim' => $nim,
            'atribut' => [
                'prodi_id' => $prodi?->id,
                'nim' => $nim,
                'nama' => $nama,
                'tempat_lahir' => $tempat ?? '',
                'tanggal_lahir' => $tgl?->toDateString(),
                'jk' => $jk,
                'agama' => $agama,
                'ipk' => $ipk,
                'predikat' => filled($r['predikat'] ?? null) ? trim((string) $r['predikat']) : null,
                'nik' => $nik,
                'pin' => $pin,
            ],
        ];
    }

    private function pilihProdi(string $kode, string $nim): ?Prodi
    {
        $calon = $this->prodi->where('kode_prodi', $kode);
        if ($calon->count() > 1) {
            $kelas = strlen($nim) === 11 ? 'RPL' : 'Reguler';

            return $calon->firstWhere('kelas', $kelas) ?? $calon->first();
        }

        return $calon->first();
    }

    /** @return bool true bila lulusan baru */
    private function simpan(array $hasil, GelombangYudisium $g, ImporYudisium $laporan, array $oleh): bool
    {
        $a = $hasil['atribut'];
        $l = Lulusan::where('nim', $a['nim'])->first();
        $baru = ! $l;
        $alasan = array_column($hasil['tanda'], 0);

        if ($baru) {
            $l = new Lulusan(['tahap' => TahapIjazah::Diimpor, 'kuota_draft' => config('panada.draft.kuota', 2)]);
        }
        $lama = $baru ? null : $l->only(['nama', 'tempat_lahir', 'prodi_id', 'gelombang_id']);

        if (! $baru && $a['pin'] === null) {
            unset($a['pin']);         // jangan hapus PIN yang sudah diisi petugas
        }
        $l->fill(array_merge($a, $hasil['kontak'] ?? [], ['gelombang_id' => $g->id, 'catatan_impor' => $alasan ?: null]));
        $l->save();

        $sumber = trim(($g->nomor_sk ? "SK {$g->nomor_sk}" : $g->nama).' · '.$laporan->nama_berkas);
        if ($baru) {
            $l->catat('Diimpor dari SK', $oleh, ['sumber' => $sumber, 'gelombang' => $g->nama]);
        } else {
            $l->catat('Data diperbarui dari impor', $oleh, ['sumber' => $sumber, 'lama' => $lama]);
        }

        foreach ($hasil['tanda'] as [$teks, $kategori]) {
            if ($kategori && ! $l->masalah()->where('status', 'terbuka')->where('catatan', $teks)->exists()) {
                $l->masalah()->create([
                    'kategori' => $kategori,
                    'catatan' => $teks,
                    'dibuka_oleh' => $oleh['tipe'] === 'user' ? $oleh['id'] : null,
                ]);
                $l->catat('Ditandai bermasalah', $oleh, ['kategori' => $kategori, 'catatan' => $teks]);
            }
        }

        return $baru;
    }

    private function catatanBaris(int $no, array $r, array $hasil, string $status): array
    {
        return [
            'baris' => $no,
            'nim' => $hasil['nim'] ?: (string) ($r['nim'] ?? ''),
            'nama' => (string) ($r['nama'] ?? ''),
            'status' => $status,
            'alasan' => $status === 'ditolak' ? $hasil['tolak'] : array_column($hasil['tanda'], 0),
            // Data mentah TANPA NIK/PIN/tanggal lahir: laporan ditampilkan di layar dan bisa diunduh.
            'data' => array_map(fn ($v) => is_scalar($v) ? (string) $v : null, array_diff_key($r, array_flip(['nik', 'pin', 'tanggal_lahir', 'tempat_tanggal_lahir']))),
        ];
    }
}
