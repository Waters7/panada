<?php

namespace App\Livewire\Admin;

use App\Models\Pengaturan;
use App\Services\Kontak;
use App\Services\WaGateway;
use App\Support\PengaturanNotifikasi as Terapkan;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Pengaturan Notifikasi')]
class PengaturanNotifikasi extends KomponenPetugas
{
    /** Isian non-rahasia. Kata sandi SMTP & token WA tidak pernah dikirim ke browser. */
    public array $f = [];

    public string $mailPassword = '';

    public string $waToken = '';

    public bool $hapusMailPassword = false;

    public bool $hapusWaToken = false;

    public string $ujiEmail = '';

    public string $ujiWa = '';

    public function mount(): void
    {
        abort_unless($this->petugas()->can('notifikasi.atur'), 403);
        $this->isi();
        $this->ujiEmail = (string) $this->petugas()->email;
    }

    private function isi(): void
    {
        $p = fn (string $k, ?string $b = '') => Pengaturan::ambil($k) ?? $b;
        $this->f = [
            'mail_host' => $p('mail_host'),
            'mail_port' => $p('mail_port', '587'),
            'mail_enkripsi' => $p('mail_enkripsi', 'tls'),
            'mail_username' => $p('mail_username'),
            'mail_from_address' => $p('mail_from_address', (string) config('mail.from.address')),
            'mail_from_name' => $p('mail_from_name', (string) config('mail.from.name')),
            'wa_gateway' => $p('wa_gateway'),
        ];
        $this->mailPassword = $this->waToken = '';
        $this->hapusMailPassword = $this->hapusWaToken = false;
    }

    public function simpan(): void
    {
        $this->resetErrorBag();
        $this->validate([
            'f.mail_host' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9.-]+$/'],
            'f.mail_port' => 'nullable|integer|between:1,65535',
            'f.mail_enkripsi' => 'required|in:tls,ssl',
            'f.mail_username' => 'nullable|string|max:150',
            'f.mail_from_address' => 'nullable|email|max:150',
            'f.mail_from_name' => 'nullable|string|max:100',
            'mailPassword' => 'nullable|string|max:200',
            'f.wa_gateway' => 'nullable|url:https|max:200',
            'waToken' => 'nullable|string|max:200',
        ], [
            'f.mail_host.regex' => 'Server SMTP hanya nama host, mis. smtp.gmail.com (tanpa http://).',
            'f.wa_gateway.url' => 'Alamat gateway harus diawali https://, mis. https://api.fonnte.com/send.',
            'f.mail_from_address.email' => 'Alamat pengirim harus email yang valid.',
        ], [
            'f.mail_host' => 'server SMTP', 'f.mail_port' => 'port', 'f.mail_username' => 'nama pengguna SMTP',
            'f.mail_from_name' => 'nama pengirim', 'mailPassword' => 'kata sandi SMTP', 'waToken' => 'token WA',
        ]);

        $oleh = $this->petugas()->id;
        foreach ($this->f as $k => $v) {
            Pengaturan::simpan($k, is_string($v) ? trim($v) : (string) $v, $oleh);
        }
        // Kosong = tidak diubah; centang "hapus" untuk mengosongkan.
        if ($this->mailPassword !== '' || $this->hapusMailPassword) {
            Pengaturan::simpan('mail_password', $this->hapusMailPassword ? null : $this->mailPassword, $oleh);
        }
        if ($this->waToken !== '' || $this->hapusWaToken) {
            Pengaturan::simpan('wa_token', $this->hapusWaToken ? null : $this->waToken, $oleh);
        }

        activity()->causedBy($this->petugas())
            ->withProperties(['smtp' => $this->f['mail_host'] ?: '(kosong)', 'wa_gateway' => $this->f['wa_gateway'] ?: '(kosong)'])
            ->log('Ubah pengaturan notifikasi');

        $this->terapkanSekarang();
        Artisan::call('queue:restart');   // pekerja antrean memuat pengaturan baru
        $this->isi();
        session()->flash('pesan', 'Pengaturan disimpan. Kirim pesan uji untuk memastikan.');
    }

    private function terapkanSekarang(): void
    {
        Terapkan::terapkan();
        app('mail.manager')->purge();
    }

    public function kirimEmailUji(): void
    {
        $this->resetErrorBag();
        $this->validate(['ujiEmail' => 'required|email'], [], ['ujiEmail' => 'email tujuan']);
        $this->terapkanSekarang();
        if (! Pengaturan::terisi('mail_host')) {
            $this->addError('ujiEmail', 'Isi dan simpan pengaturan SMTP dulu.');

            return;
        }
        try {
            Mail::raw("Ini email uji dari PANADA.\nBila Anda menerima pesan ini, pengaturan SMTP sudah benar.\n\n— PANADA, Poltekkes Kemenkes Manado",
                fn ($m) => $m->to($this->ujiEmail)->subject('PANADA · Email uji'));
            session()->flash('pesan', 'Email uji terkirim ke '.$this->ujiEmail.'. Periksa kotak masuk (juga folder spam).');
        } catch (\Throwable $e) {
            $this->addError('ujiEmail', 'Gagal mengirim: '.$this->ringkas($e->getMessage()));
        }
    }

    public function kirimWaUji(WaGateway $wa): void
    {
        $this->resetErrorBag();
        if (! Kontak::waValid($this->ujiWa)) {
            $this->addError('ujiWa', 'Nomor WhatsApp harus format 08… atau +62… (10–13 digit).');

            return;
        }
        $this->terapkanSekarang();
        if (! WaGateway::aktif()) {
            $this->addError('ujiWa', 'Isi dan simpan alamat gateway WA dulu.');

            return;
        }
        try {
            $wa->kirim(Kontak::wa($this->ujiWa), 'Pesan uji dari PANADA (Poltekkes Kemenkes Manado). Bila pesan ini sampai, pengaturan WhatsApp sudah benar.');
            session()->flash('pesan', 'WA uji terkirim ke '.$this->ujiWa.'.');
        } catch (\Throwable $e) {
            $this->addError('ujiWa', 'Gagal mengirim: '.$this->ringkas($e->getMessage()));
        }
    }

    /** Pesan galat tanpa membocorkan kata sandi/token. */
    private function ringkas(string $pesan): string
    {
        foreach ([Pengaturan::ambil('mail_password'), Pengaturan::ambil('wa_token')] as $rahasia) {
            if ($rahasia) {
                $pesan = str_replace($rahasia, '••••', $pesan);
            }
        }

        return mb_strimwidth(trim(preg_replace('/\s+/', ' ', $pesan)), 0, 300, '…');
    }

    public function render()
    {
        return view('livewire.admin.pengaturan-notifikasi', [
            'adaSandi' => Pengaturan::terisi('mail_password'),
            'adaToken' => Pengaturan::terisi('wa_token'),
        ]);
    }
}
