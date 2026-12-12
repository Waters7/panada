<?php

namespace App\Services;

use App\Jobs\KirimPengingatTracer;
use App\Models\Lulusan;
use App\Models\Pengingat;
use Illuminate\Support\Facades\Storage;

/** Templat pesan pengingat (bisa diubah admin tracer) dan antrean pengiriman WA/email. */
class PengingatTracer
{
    private const BERKAS = 'pengaturan/tracer.json';

    /** @return array{wa: string, email_subjek: string, email: string} */
    public function templat(): array
    {
        $simpan = Storage::disk('local')->exists(self::BERKAS) ? json_decode(Storage::disk('local')->get(self::BERKAS), true) : [];

        return [
            'wa' => $simpan['wa'] ?? config('panada.tracer.templat_wa'),
            'email_subjek' => $simpan['email_subjek'] ?? config('panada.tracer.templat_email_subjek'),
            'email' => $simpan['email'] ?? config('panada.tracer.templat_email'),
        ];
    }

    public function simpanTemplat(array $t): void
    {
        Storage::disk('local')->put(self::BERKAS, json_encode(array_intersect_key($t, array_flip(['wa', 'email_subjek', 'email'])), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function isi(string $templat, Lulusan $l): string
    {
        return strtr($templat, [
            '{nama}' => $l->nama,
            '{nim}' => $l->nim,
            '{prodi}' => $l->prodi->nama_singkat,
            '{tautan}' => config('panada.tracer.url_kuesioner'),
        ]);
    }

    public function tautanWa(Lulusan $l, string $nomor): ?string
    {
        $wa = Kontak::wa($nomor);

        return $wa ? 'https://wa.me/'.$wa.'?text='.rawurlencode($this->isi($this->templat()['wa'], $l)) : null;
    }

    /** Catat pengingat WA satu-satu (dikirim petugas sendiri lewat wa.me). */
    public function catatManual(Lulusan $l): Pengingat
    {
        return $l->pengingat()->create([
            'kanal' => 'wa', 'templat' => 'wa.me', 'status' => 'terkirim', 'dikirim_at' => now(),
        ]);
    }

    /**
     * Antrekan pengiriman massal. WA lewat gateway diberi jeda antarpesan.
     *
     * @param  iterable<array{lulusan: Lulusan, email: ?string, wa: ?string, email_valid: bool, wa_valid: bool}>  $daftar
     * @return array{antre: int, dilewati: int}
     */
    public function antrekan(string $kanal, iterable $daftar): array
    {
        $antre = $lewat = 0;
        $jeda = (int) config('panada.wa.jeda_detik');
        foreach ($daftar as $x) {
            $tujuan = $kanal === 'wa' ? Kontak::wa($x['wa']) : ($x['email_valid'] ? $x['email'] : null);
            if (! $tujuan) {
                $lewat++;

                continue;
            }
            $p = $x['lulusan']->pengingat()->create(['kanal' => $kanal, 'templat' => $kanal === 'wa' ? 'gateway' : 'email', 'status' => 'antre']);
            $job = KirimPengingatTracer::dispatch($p->id, $tujuan);
            if ($kanal === 'wa') {
                $job->delay(now()->addSeconds($antre * $jeda));
            }
            $antre++;
        }

        return ['antre' => $antre, 'dilewati' => $lewat];
    }
}
