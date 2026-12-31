<?php

namespace App\Livewire;

use App\Livewire\Concerns\FormTracer;
use App\Models\Lulusan;
use App\Models\TracerKiriman;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Isi tracer tanpa login, khusus tahun lulus yang disurvei. Halaman ini terbuka untuk umum, jadi tidak pernah
 * menampilkan data yang tersimpan; koreksi dan unduhan hanya lewat petugas (Admin\TracerKiriman).
 * NIM yang sama tetap diterima dan ditandai di halaman petugas.
 */
#[Layout('layouts::panada')]
#[Title('Isi Tracer Study')]
class IsiTracer extends Component
{
    use FormTracer;

    private const MAKS_KIRIM = 40;   // per alamat IP tiap 10 menit; cukup longgar untuk wifi kampus

    public bool $benar = false;

    /** Jebakan bot: manusia tidak melihat kolom ini. */
    public string $situs = '';

    #[Locked]
    public bool $terkirim = false;

    public function kirim(): void
    {
        if ($this->situs !== '') {
            $this->terkirim = true;

            return;
        }
        if (! TracerKiriman::dibuka()) {
            return;   // tampilan menjelaskan bahwa pengisian sudah ditutup
        }
        $kunci = 'isi-tracer:'.request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_KIRIM)) {
            $this->addError('kirim', 'Terlalu banyak pengiriman dari jaringan ini. Coba lagi dalam '.(int) ceil(RateLimiter::availableIn($kunci) / 60).' menit.');

            return;
        }
        RateLimiter::hit($kunci, 600);

        $tahun = (int) config('panada.tracer.tahun_survei');
        $this->rapikanForm();
        $simpan = $this->periksaForm([
            'benar' => 'accepted',
            'form.nim' => ['required', 'digits_between:8,20', function ($a, $v, $gagal) use ($tahun) {
                if (Lulusan::where('nim', $v)->exists()) {
                    $gagal("Halaman ini khusus lulusan {$tahun}. NIM ini tercatat sebagai lulusan tahun lain.");
                }
            }],
        ], [
            'benar.accepted' => 'Centang pernyataan ini dulu.',
            'form.nim.digits_between' => 'NIM terdiri dari 8 sampai 20 angka.',
        ]);

        TracerKiriman::create([...$simpan, 'tahun_lulus' => $tahun]);
        $this->reset('form', 'benar');
        $this->terkirim = true;
        $this->js('window.scrollTo({ top: 0 })');
    }

    public function isiLagi(): void
    {
        $this->reset('form', 'benar', 'terkirim');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.isi-tracer', [
            'tahun' => (int) config('panada.tracer.tahun_survei'),
            'dibuka' => TracerKiriman::dibuka(),
            'bidang' => $this->daftarBidang(),
        ]);
    }
}
