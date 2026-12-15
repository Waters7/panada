<?php

namespace App\Services;

use App\Enums\TahapIjazah;
use App\Models\Lulusan;
use App\Models\TandaTerimaIjazah;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Menyimpan tanda terima dan memindahkan lulusan ke tahap "Diterima" (CLAUDE.md aturan 5 & 7).
 * Hanya untuk ijazah berstatus Siap diambil dan tanpa masalah terbuka.
 */
class TandaTerimaService
{
    public function __construct(private TandaTerimaPdf $pdf) {}

    /** Alasan lulusan belum bisa diberi tanda terima, atau null bila bisa. */
    public function alasanTidakBisa(Lulusan $l): ?string
    {
        if ($l->tahap === TahapIjazah::Diterima) {
            return 'Ijazah sudah diterima.';
        }
        if ($l->tahap !== TahapIjazah::SiapDiambil) {
            return 'Ijazah belum berstatus Siap diambil (sekarang: '.$l->tahap->label().'). Ubah tahapnya di Status Ijazah terlebih dahulu.';
        }
        if ($l->punyaMasalahTerbuka()) {
            return 'Lulusan ditandai bermasalah. Selesaikan masalahnya terlebih dahulu.';
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data  data tervalidasi dari TandaTerimaController::simpan
     * @param  array<string, UploadedFile|null>  $berkas  surat_kuasa, ktp_wakil, bukti_wisuda, foto
     */
    public function simpan(Lulusan $l, array $data, array $berkas, User $petugas): TandaTerimaIjazah
    {
        $tt = DB::transaction(function () use ($l, $data, $berkas, $petugas) {
            /** @var Lulusan $kunci */
            $kunci = Lulusan::whereKey($l->getKey())->lockForUpdate()->firstOrFail();
            if ($alasan = $this->alasanTidakBisa($kunci)) {
                throw new HttpException(409, $alasan);
            }

            $wisuda = $data['cara'] === 'wisuda';
            $wakil = ! $wisuda && $data['penerima'] === 'wakil';
            $folder = "tanda-terima/{$kunci->id}/".now()->format('YmdHis');
            $simpan = fn (?UploadedFile $f) => $f?->store($folder, 'local');

            $tt = $kunci->tandaTerima()->create([
                'cetak_ijazah_id' => $kunci->cetak()->value('id'),
                'diisi_oleh' => $wisuda ? 'admin' : 'lulusan',
                'cara' => $data['cara'],
                'diterima_at' => $data['diterima_at'],
                'alasan_koreksi_tanggal' => $data['alasan_koreksi_tanggal'] ?? null,
                'penerima' => $wakil ? 'wakil' : 'sendiri',
                'nama_wakil' => $wakil ? trim($data['nama_wakil']) : null,
                'hubungan_wakil' => $wakil ? $data['hubungan_wakil'] : null,
                'hp_wakil' => $wakil ? $data['hp_wakil'] : null,
                'surat_kuasa_path' => $wakil ? ($data['surat_kuasa_path'] ?? $simpan($berkas['surat_kuasa'] ?? null)) : null,
                'ktp_wakil_path' => $wakil ? ($data['ktp_wakil_path'] ?? $simpan($berkas['ktp_wakil'] ?? null)) : null,
                'acara_wisuda' => $wisuda ? trim($data['acara_wisuda']) : null,
                'bukti_wisuda_path' => $wisuda ? ($data['bukti_wisuda_path'] ?? $simpan($berkas['bukti_wisuda'] ?? null)) : null,
                'dokumen_diterima' => array_values($data['dokumen']),
                'pemeriksaan_ok' => true,
                'ttd_penerima_path' => $data['ttd_penerima_path']
                    ?? (! empty($data['ttd_penerima']) ? $this->simpanTtd($folder, 'penerima', $data['ttd_penerima']) : null),
                'ttd_petugas_path' => $data['ttd_petugas_path'] ?? $this->simpanTtd($folder, 'petugas', $data['ttd_petugas']),
                'petugas_id' => $petugas->id,
                'foto_path' => $simpan($berkas['foto'] ?? null),
                'kode_qr' => $this->kodeBaru(),
            ]);

            $keterangan = ($wisuda ? 'diberikan saat wisuda' : 'diserahkan di loket')
                .($wakil ? " kepada wakil ({$tt->hubungan_wakil}: {$tt->nama_wakil})" : '')
                .', diterima '.self::waktu($tt->diterima_at)
                .($tt->alasan_koreksi_tanggal ? " · tanggal dikoreksi: {$tt->alasan_koreksi_tanggal}" : '')
                ." · kode {$tt->kode_qr}";
            $kunci->pindahTahap(TahapIjazah::Diterima, $petugas->pelaku(), $keterangan);
            $kunci->pengisianTandaTerima()->delete();   // isian HP sudah dipakai; berkasnya tetap dirujuk tanda terima

            return $tt;
        });

        if (empty($data['tanpa_email'])) {
            DB::afterCommit(fn () => $this->kirimEmail($tt->fresh('lulusan')));
        }

        return $tt;
    }

    /**
     * Tanda terima wisuda massal (aturan 7): satu daftar terima wisuda bertanda tangan + satu TTD petugas
     * dipakai bersama untuk semua lulusan terpilih; setiap lulusan tetap mendapat tanda terima & riwayat sendiri.
     *
     * @param  iterable<Lulusan>  $daftar
     * @return array{ok: int, dilewati: array<string, string>}
     */
    public function simpanMassalWisuda(iterable $daftar, array $data, UploadedFile $bukti, User $petugas): array
    {
        $folder = 'tanda-terima/wisuda-massal/'.now()->format('YmdHis').'-'.$petugas->id;
        $dasar = [
            'cara' => 'wisuda',
            'diterima_at' => $data['diterima_at'],
            'acara_wisuda' => $data['acara_wisuda'],
            'dokumen' => $data['dokumen'],
            'bukti_wisuda_path' => $bukti->store($folder, 'local'),
            'ttd_petugas_path' => $this->simpanTtd($folder, 'petugas', $data['ttd_petugas']),
            'tanpa_email' => empty($data['kirim_email']),
        ];
        $ok = 0;
        $dilewati = [];
        foreach ($daftar as $l) {
            if ($alasan = $this->alasanTidakBisa($l)) {
                $dilewati[$l->nim] = $alasan;

                continue;
            }
            $this->simpan($l, $dasar, [], $petugas);
            $ok++;
        }

        return ['ok' => $ok, 'dilewati' => $dilewati];
    }

    /** "Jumat, 22 Januari 2027 pukul 10.15" */
    public static function waktu(CarbonInterface $t): string
    {
        return $t->locale('id')->translatedFormat('l, j F Y').' pukul '.$t->format('H.i');
    }

    private function kirimEmail(TandaTerimaIjazah $tt): void
    {
        $l = $tt->lulusan;
        if (! $l->email) {
            return;
        }
        try {
            $isi = "Yth. {$l->nama},\n\nIjazah Anda tercatat diterima pada ".self::waktu($tt->diterima_at)
                .' ('.strtolower($tt->caraLabel()).").\nSalinan tanda terima terlampir. Kode tanda terima: {$tt->kode_qr}.\n\n"
                .'Simpan email ini sebagai bukti. Bila ada kesalahan data pada ijazah, hubungi bagian akademik.'
                ."\n\nPANADA · Poltekkes Kemenkes Manado";
            $lampiran = $this->pdf->buat($tt);
            Mail::raw($isi, fn ($m) => $m->to($l->email, $l->nama)
                ->subject('Tanda terima ijazah · '.$l->nim)
                ->attachData($lampiran, "tanda-terima-{$l->nim}.pdf", ['mime' => 'application/pdf']));
            $l->catat('Email tanda terima dikirim', ['tipe' => 'sistem'], ['email' => $l->email]);
        } catch (Throwable $e) {
            report($e);
            $l->catat('Email tanda terima gagal dikirim', ['tipe' => 'sistem'], ['email' => $l->email]);
        }
    }

    private function simpanTtd(string $folder, string $nama, string $dataUrl): string
    {
        Storage::disk('local')->put($p = "{$folder}/ttd-{$nama}.png", base64_decode(Str::after($dataUrl, 'base64,')));

        return $p;
    }

    private function kodeBaru(): string
    {
        // Tanpa 0/O/1/I agar mudah dibaca dari kertas.
        do {
            $kode = 'TT-'.strtr(Str::upper(Str::random(6)), ['0' => 'X', 'O' => 'Y', 'I' => 'Z', '1' => 'W']);
        } while (TandaTerimaIjazah::where('kode_qr', $kode)->exists());

        return $kode;
    }
}
