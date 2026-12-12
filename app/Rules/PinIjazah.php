<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nomor Ijazah Nasional: 21 digit = kode PT (6) + kode prodi (5) + tahun lulus (4) + 1 digit + urut (5).
 * Kosong diperbolehkan (draft). Teks non-angka seperti "Belum ada PIN" ditolak di sini;
 * importer harus mengubahnya menjadi null lebih dulu (lihat Normalisasi::pin()).
 */
class PinIjazah implements ValidationRule
{
    public function __construct(
        private string $kodePt,
        private string $kodeProdi,
        private ?int $tahunLulus = null,
        private ?string $pinLama = null,   // untuk perbaikan ijazah: PIN baru wajib berbeda
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $pin = (string) $value;

        if (! preg_match('/^\d{21}$/', $pin)) {
            $fail('PIN harus 21 digit angka.');

            return;
        }

        $prefix = $this->kodePt.$this->kodeProdi;
        if (! str_starts_with($pin, $prefix)) {
            $fail("PIN harus diawali {$prefix}.");

            return;
        }

        if ($this->tahunLulus !== null && (int) substr($pin, 11, 4) !== $this->tahunLulus) {
            $fail('Tahun pada PIN tidak sama dengan tahun lulus.');

            return;
        }

        if ($this->pinLama !== null && $pin === $this->pinLama) {
            $fail('Perbaikan ijazah wajib memakai PIN baru, bukan PIN lama.');
        }
    }
}
