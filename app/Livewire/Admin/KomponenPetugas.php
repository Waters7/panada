<?php

namespace App\Livewire\Admin;

use App\Models\Jurusan;
use App\Models\Lulusan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/** Dasar komponen petugas: pengguna aktif + query lulusan yang sudah dibatasi sesuai peran. */
abstract class KomponenPetugas extends Component
{
    protected function petugas(): User
    {
        /** @var User $u */
        $u = auth('web')->user();

        return $u;
    }

    /** @return Builder<Lulusan> */
    protected function lulusan(): Builder
    {
        return $this->petugas()->batasiLulusan(Lulusan::query());
    }

    protected function jurusanTerkunci(): ?int
    {
        return $this->petugas()->terbatasJurusan() ? (int) $this->petugas()->jurusan_id : null;
    }

    protected function daftarJurusan()
    {
        $kunci = $this->jurusanTerkunci();

        return Jurusan::query()->when($kunci, fn ($q) => $q->whereKey($kunci))->orderBy('id')->get();
    }
}
