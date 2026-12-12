<?php

namespace App\Livewire\Concerns;

use App\Models\Prodi;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * Urutkan tabel ber-halaman di server: klik judul kolom (<x-th-urut>) → naik, klik lagi → turun.
 * Komponen mendefinisikan kolomUrut(): kunci => fn (Builder $q, string $arah).
 */
trait UrutTabel
{
    #[Url]
    public string $urut = '';

    #[Url]
    public string $arah = 'asc';

    /** @return array<string, callable(Builder, string): mixed> */
    abstract protected function kolomUrut(): array;

    public function urutkan(string $kolom): void
    {
        if (! array_key_exists($kolom, $this->kolomUrut())) {
            return;
        }
        $this->arah = $this->urut === $kolom && $this->arah === 'asc' ? 'desc' : 'asc';
        $this->urut = $kolom;
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    protected function terapkanUrut(Builder $q, callable $bawaan): Builder
    {
        $f = $this->kolomUrut()[$this->urut] ?? null;
        $f ? $f($q, $this->arah === 'desc' ? 'desc' : 'asc') : $bawaan($q);

        return $q;
    }

    /** Urutan lulusan umum: nama, nim, prodi (urutan master), tahap. */
    protected static function urutLulusan(): array
    {
        return [
            'nama' => fn ($q, $a) => $q->orderBy('nama', $a),
            'nim' => fn ($q, $a) => $q->orderBy('nim', $a),
            'prodi' => fn ($q, $a) => $q->orderBy(Prodi::select('urutan')->whereColumn('prodi.id', 'lulusan.prodi_id'), $a)->orderBy('nama'),
            'tahap' => fn ($q, $a) => $q->orderBy('tahap', $a)->orderBy('nama'),
            'ttl' => fn ($q, $a) => $q->orderBy('tempat_lahir', $a)->orderBy('nama'),
        ];
    }
}
