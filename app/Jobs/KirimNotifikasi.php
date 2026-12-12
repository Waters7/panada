<?php

namespace App\Jobs;

use App\Models\Lulusan;
use App\Services\Kontak;
use App\Services\WaGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Notifikasi ke lulusan lewat email dan WA gateway (bila diatur). Hasil tercatat di riwayat proses. */
class KirimNotifikasi implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public int $lulusanId, public string $judul, public string $isi) {}

    public function handle(WaGateway $wa): void
    {
        $l = Lulusan::find($this->lulusanId);
        if (! $l) {
            return;
        }
        $kanal = [];

        if (Kontak::emailValid($l->email)) {
            try {
                Mail::raw($this->isi."\n\n— PANADA, Poltekkes Kemenkes Manado", fn ($m) => $m->to($l->email, $l->nama)->subject('PANADA · '.$this->judul));
                $kanal[] = 'email';
            } catch (\Throwable $e) {
                Log::warning('Notifikasi email gagal', ['lulusan' => $l->id, 'galat' => $e->getMessage()]);
            }
        }
        if (WaGateway::aktif() && Kontak::waValid($l->no_wa)) {
            try {
                $wa->kirim($l->no_wa, "*PANADA · {$this->judul}*\n{$this->isi}");
                $kanal[] = 'WA';
            } catch (\Throwable $e) {
                Log::warning('Notifikasi WA gagal', ['lulusan' => $l->id, 'galat' => $e->getMessage()]);
            }
        }

        if ($kanal) {
            $l->catat('Notifikasi dikirim', ['tipe' => 'sistem', 'nama' => 'PANADA'], ['judul' => $this->judul, 'kanal' => implode(' & ', $kanal)]);
        }
    }
}
