<?php

namespace App\Livewire\Admin;

use App\Models\Jurusan;
use App\Models\User;
use App\Support\HakAkses as HakAksesKatalog;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Spatie\Permission\Models\Role;

/**
 * Akun petugas (hanya super admin). Pendaftaran mandiri dimatikan.
 * Masuk dengan NIP; kata sandi awal = NIP dan wajib diganti saat pertama masuk. Satu akun bisa punya beberapa peran.
 */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Pengguna')]
class Pengguna extends KomponenPetugas
{
    public array $f = [];

    public ?int $ubahId = null;

    public string $cari = '';

    public function mount(): void
    {
        $this->batal();
    }

    private function kosong(): array
    {
        return ['name' => '', 'nip' => '', 'email' => '', 'peran' => [], 'jurusan_id' => null];
    }

    public function ubah(int $id): void
    {
        $u = User::findOrFail($id);
        $this->ubahId = $id;
        $this->f = ['name' => $u->name, 'nip' => (string) $u->nip, 'email' => (string) $u->email,
            'peran' => $u->getRoleNames()->all(), 'jurusan_id' => $u->jurusan_id];
        $this->resetValidation();
    }

    public function batal(): void
    {
        $this->ubahId = null;
        $this->f = $this->kosong();
        $this->resetValidation();
    }

    public function simpan(): void
    {
        abort_unless($this->petugas()->can('pengguna.kelola'), 403);
        $this->f['nip'] = preg_replace('/\s+/', '', (string) $this->f['nip']);
        $data = $this->validate([
            'f.name' => 'required|string|max:100',
            'f.nip' => ['required', 'regex:/^\d{18}$/', Rule::unique('users', 'nip')->ignore($this->ubahId)],
            'f.email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($this->ubahId)],
            'f.peran' => 'required|array|min:1',
            'f.peran.*' => Rule::exists('roles', 'name')->where('guard_name', 'web'),
            'f.jurusan_id' => [Rule::requiredIf($this->perluJurusan((array) $this->f['peran'])), 'nullable', 'exists:jurusan,id'],
        ], [
            'f.nip.regex' => 'NIP harus 18 digit.',
            'f.nip.unique' => 'NIP ini sudah punya akun.',
            'f.peran.required' => 'Pilih minimal satu peran.',
            'f.jurusan_id.required' => 'Pilih jurusan: peran ini hanya melihat data jurusannya sendiri.',
        ])['f'];

        if ($this->ubahId === $this->petugas()->id && ! in_array('super_admin', $data['peran'], true)) {
            $this->addError('f.peran', 'Anda tidak bisa mencabut peran super admin dari akun sendiri.');

            return;
        }

        $u = $this->ubahId ? User::findOrFail($this->ubahId) : new User;
        $u->fill([
            'name' => $data['name'],
            'nip' => $data['nip'],
            'email' => filled($data['email']) ? strtolower($data['email']) : null,
            'jurusan_id' => $this->perluJurusan($data['peran']) ? $data['jurusan_id'] : null,
        ]);
        if (! $u->exists) {
            $u->password = $data['nip'];
            $u->wajib_ganti_sandi = true;
            $u->email_verified_at = now();
        }
        $u->save();
        $u->syncRoles($data['peran']);
        $this->batal();
        session()->flash('pesan', 'Akun petugas disimpan.'.($u->wasRecentlyCreated ? ' Kata sandi awal = NIP; wajib diganti saat pertama masuk.' : ''));
    }

    /** Kembalikan kata sandi ke NIP (mis. petugas lupa); wajib diganti lagi saat masuk. */
    public function setelUlang(int $id): void
    {
        abort_unless($this->petugas()->can('pengguna.kelola'), 403);
        $u = User::findOrFail($id);
        if (! $u->nip) {
            session()->flash('pesan', 'Akun ini belum punya NIP.');

            return;
        }
        $u->forceFill(['password' => $u->nip, 'wajib_ganti_sandi' => true])->save();
        activity()->causedBy($this->petugas())->performedOn($u)->log('Kata sandi disetel ulang ke NIP');
        session()->flash('pesan', "Kata sandi {$u->name} disetel ulang ke NIP.");
    }

    /** Akun wajib punya jurusan bila memegang admin jurusan, atau semua perannya tanpa hak "jurusan.semua" (kecuali super admin). */
    public function perluJurusan(array $peran): bool
    {
        if (in_array('admin_jurusan', $peran, true)) {
            return true;
        }
        if ($peran === [] || in_array('super_admin', $peran, true)) {
            return false;
        }

        return ! Role::whereIn('name', $peran)->where('guard_name', 'web')
            ->whereHas('permissions', fn ($p) => $p->where('name', 'jurusan.semua'))->exists();
    }

    public function render()
    {
        $q = User::with('roles', 'jurusan')->orderBy('name');
        if ($this->cari !== '') {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$this->cari}%")->orWhere('nip', 'like', "%{$this->cari}%"));
        }

        return view('livewire.admin.pengguna', [
            'semua' => $q->get(),
            'jurusan' => Jurusan::orderBy('id')->get(),
            'semuaPeran' => Role::where('guard_name', 'web')->orderBy('id')->pluck('name')
                ->mapWithKeys(fn ($n) => [$n => HakAksesKatalog::labelPeran($n)]),
            'perluJurusan' => $this->perluJurusan((array) $this->f['peran']),
        ]);
    }
}
