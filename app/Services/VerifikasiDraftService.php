<?php

namespace App\Services;

use App\Enums\TahapIjazah;
use App\Models\Lulusan;
use App\Models\VerifikasiLulusan;
use App\Support\Normalisasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Menyimpan hasil verifikasi draft oleh lulusan dan memindahkan tahap ke "Dikirim lulusan". */
class VerifikasiDraftService
{
    /**
     * @param  array<string, mixed>  $data  data tervalidasi dari DraftController::kirim
     * @param  array<string, UploadedFile|null>  $bukti  bukti per komponen (nama|nim|ttl)
     */
    public function simpan(Lulusan $l, array $data, array $bukti, UploadedFile $foto, ?string $ip): VerifikasiLulusan
    {
        return DB::transaction(function () use ($l, $data, $bukti, $foto, $ip) {
            $folder = "verifikasi/{$l->id}/".now()->format('YmdHis');
            $disk = Storage::disk('local');

            $koreksi = [];
            foreach (array_keys(VerifikasiLulusan::KOMPONEN) as $k) {
                if (! $data["{$k}_ok"]) {
                    $koreksi[$k] = [
                        'benar' => trim($data["{$k}_benar"]),
                        'bukti' => $bukti[$k]->store($folder, 'local'),
                    ];
                }
            }

            if ($data['nik_status'] === 'koreksi') {
                $koreksi['nik'] = [
                    'benar' => Crypt::encryptString($data['nik_benar']),
                    'bukti' => $bukti['nik']->store($folder, 'local'),
                ];
            }

            $ttd = [];
            foreach (['nama', 'nim', 'ttl'] as $k) {
                $png = base64_decode(Str::after($data["ttd_{$k}"], 'base64,'));
                $disk->put($p = "{$folder}/ttd-{$k}.png", $png);
                $ttd[$k] = $p;
            }

            $ext = $foto->extension() === 'png' ? 'png' : 'jpg';
            $fotoPath = $foto->storeAs('foto', "{$l->nim}-".now()->format('YmdHis').".{$ext}", 'local');

            $v = $l->verifikasi()->create([
                'nama_ok' => (bool) $data['nama_ok'],
                'nim_ok' => (bool) $data['nim_ok'],
                'ttl_ok' => (bool) $data['ttl_ok'],
                'nik_status' => $data['nik_status'],
                'koreksi' => $koreksi ?: null,
                'ttd_nama_path' => $ttd['nama'],
                'ttd_nim_path' => $ttd['nim'],
                'ttd_ttl_path' => $ttd['ttl'],
                'pernyataan_at' => now(),
                'kode_verifikasi' => $this->kodeBaru(),
                'ip' => $ip,
            ]);

            $kontakLama = $l->only(['email', 'no_wa']);
            if ($data['nik_status'] === 'diisi') {
                $l->nik = $data['nik_benar'];
                $l->catat('NIK diisi lulusan', $l->pelaku(), ['nik' => '••••'.substr($data['nik_benar'], -4)]);
            }
            $l->fill([
                'email' => strtolower(trim($data['email'])),
                'no_wa' => Normalisasi::wa($data['no_wa']),
                'foto_path' => $fotoPath,
                'judul_tugas_akhir' => trim(preg_replace('/\s+/', ' ', $data['judul_tugas_akhir'])),
            ])->save();

            $oleh = $l->pelaku();
            $l->catat('Foto diunggah', $oleh);
            if ($kontakLama !== $l->only(['email', 'no_wa'])) {
                $l->catat('Kontak diperbarui', $oleh, ['email' => $l->email, 'no_wa' => $l->no_wa]);
            }
            $l->pindahTahap(TahapIjazah::DikirimLulusan, $oleh, 'Kode verifikasi '.$v->kode_verifikasi
                .($v->semuaSesuai() ? '' : ' · ada koreksi: '.implode(', ', array_keys($koreksi))).($v->nik_status === 'diisi' ? ' · NIK diisi lulusan' : ''));

            return $v;
        });
    }

    private function kodeBaru(): string
    {
        // Tanpa 0/O/1/I agar mudah dibaca dari kertas.
        do {
            $kode = 'PND-'.strtr(Str::upper(Str::random(6)), ['0' => 'X', 'O' => 'Y', 'I' => 'Z', '1' => 'W']);
        } while (VerifikasiLulusan::where('kode_verifikasi', $kode)->exists());

        return $kode;
    }
}
