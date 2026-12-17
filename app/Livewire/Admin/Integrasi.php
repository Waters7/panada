<?php

namespace App\Livewire\Admin;

use App\Models\KlienIntegrasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/** Aplikasi lain yang boleh membaca data PANADA lewat API: buat token, matikan, dan lihat pemakaiannya. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Integrasi Aplikasi')]
class Integrasi extends KomponenPetugas
{
    public string $nama = '';

    public string $penanggungJawab = '';

    /** @var list<string> */
    public array $izin = [];

    public string $alamatIp = '';

    public string $kedaluwarsa = '';

    /** Token yang baru dibuat. Protected: hanya ada pada tampilan saat itu, tidak ikut tersimpan di keadaan komponen. */
    protected ?string $tokenTampil = null;

    protected ?string $tokenUntuk = null;

    public function boot(): void
    {
        abort_unless((bool) $this->petugas()?->can('integrasi.kelola'), 403);
    }

    public function buat(): void
    {
        $ip = array_values(array_filter(preg_split('/[\s,]+/', $this->alamatIp)));
        $this->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('klien_integrasi', 'nama')],
            'penanggungJawab' => 'required|string|max:150',
            'izin' => 'required|array|min:1',
            'izin.*' => Rule::in(array_keys(KlienIntegrasi::IZIN)),
            'kedaluwarsa' => 'nullable|date_format:Y-m-d|after:today',
            'alamatIp' => [function ($a, $v, $gagal) use ($ip) {
                foreach ($ip as $x) {
                    [$alamat, $masker] = [...explode('/', $x, 2), null];
                    if (! filter_var($alamat, FILTER_VALIDATE_IP) || ($masker !== null && (! ctype_digit($masker) || (int) $masker > (str_contains($alamat, ':') ? 128 : 32)))) {
                        $gagal("Alamat IP \"{$x}\" tidak benar.");
                    }
                }
            }],
        ], ['nama.required' => 'Isi nama aplikasi.', 'nama.unique' => 'Nama aplikasi sudah terdaftar.', 'penanggungJawab.required' => 'Isi nama penanggung jawab.',
            'izin.*' => 'Pilih minimal satu data yang boleh dibaca.', 'kedaluwarsa.*' => 'Tanggal harus setelah hari ini.']);

        $k = new KlienIntegrasi(['nama' => trim($this->nama), 'penanggung_jawab' => trim($this->penanggungJawab), 'izin' => array_values($this->izin),
            'alamat_ip' => $ip ?: null, 'kedaluwarsa_at' => $this->kedaluwarsa ?: null, 'dibuat_oleh' => $this->petugas()->id]);
        $this->tampilkan($k->tokenBaru(), $k);
        $k->save();
        $this->catat($k, 'Aplikasi integrasi didaftarkan');
        $this->reset('nama', 'penanggungJawab', 'izin', 'alamatIp', 'kedaluwarsa');
    }

    public function gantiToken(int $id): void
    {
        $k = KlienIntegrasi::findOrFail($id);
        $this->tampilkan($k->tokenBaru(), $k);
        $k->save();
        $this->catat($k, 'Token integrasi diganti');
    }

    public function ubahAktif(int $id): void
    {
        $k = KlienIntegrasi::findOrFail($id);
        $k->update(['aktif' => ! $k->aktif]);
        $this->catat($k, $k->aktif ? 'Aplikasi integrasi diaktifkan' : 'Aplikasi integrasi dimatikan');
    }

    private function tampilkan(string $token, KlienIntegrasi $k): void
    {
        $this->tokenTampil = $token;
        $this->tokenUntuk = $k->nama;
    }

    private function catat(KlienIntegrasi $k, string $kejadian): void
    {
        activity()->causedBy($this->petugas())->withProperties(['aplikasi' => $k->nama, 'izin' => $k->izin])->log($kejadian);
    }

    public function render()
    {
        return view('livewire.admin.integrasi', [
            'klien' => KlienIntegrasi::orderByDesc('aktif')->orderBy('nama')->get(),
            'pemakaian' => DB::table('log_integrasi')->where('terjadi_at', '>=', now()->subDays(30))
                ->selectRaw('klien_id, count(*) n, sum(kode_jawaban >= 400) gagal')->groupBy('klien_id')->get()->keyBy('klien_id'),
            'log' => DB::table('log_integrasi as l')->join('klien_integrasi as k', 'k.id', 'l.klien_id')->orderByDesc('l.id')->limit(20)
                ->get(['l.id', 'k.nama', 'l.alamat', 'l.kode_jawaban', 'l.ip', 'l.terjadi_at']),
            'tokenTampil' => $this->tokenTampil,
            'tokenUntuk' => $this->tokenUntuk,
        ]);
    }
}
