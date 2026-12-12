<?php

namespace App\Jobs;

use App\Models\Pengingat;
use App\Services\PengingatTracer;
use App\Services\WaGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/** Kirim satu pengingat tracer (email atau WA gateway) dan catat hasilnya. */
class KirimPengingatTracer implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $pengingatId, public string $tujuan) {}

    public function handle(PengingatTracer $layanan): void
    {
        $p = Pengingat::with('lulusan.prodi')->find($this->pengingatId);
        if (! $p) {
            return;
        }
        $t = $layanan->templat();

        try {
            if ($p->kanal === 'email') {
                $isi = $layanan->isi($t['email'], $p->lulusan);
                Mail::raw($isi, fn ($m) => $m->to($this->tujuan)->subject($layanan->isi($t['email_subjek'], $p->lulusan)));
            } else {
                app(WaGateway::class)->kirim($this->tujuan, $layanan->isi($t['wa'], $p->lulusan));
            }
            $p->update(['status' => 'terkirim', 'dikirim_at' => now(), 'galat' => null]);
        } catch (\Throwable $e) {
            $p->update(['status' => 'gagal', 'galat' => mb_substr($e->getMessage(), 0, 500)]);
        }
    }
}
