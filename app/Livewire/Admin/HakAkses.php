<?php

namespace App\Livewire\Admin;

use App\Support\HakAkses as Katalog;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pengaturan peran & hak akses petugas (hak "hakakses.atur"; bawaan hanya super admin).
 * Super admin selalu memiliki semua hak (Gate::before) sehingga tidak bisa terkunci.
 * Peran ditetapkan ke akun di menu Pengguna.
 */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Hak Akses & Peran')]
class HakAkses extends KomponenPetugas
{
    /** @var array<int|string, array<string, bool>> id peran => [kunci hak (titik → __) => dicentang] */
    public array $matriks = [];

    public string $peranBaru = '';

    public string $salinDari = '';

    public ?string $pesan = null;

    public function mount(): void
    {
        $this->muat();
    }

    private function muat(): void
    {
        $this->matriks = [];
        foreach ($this->peranDapatDiatur() as $r) {
            $punya = $r->permissions->pluck('name')->all();
            foreach (array_keys(Katalog::semua()) as $hak) {
                $this->matriks[$r->id][self::kunci($hak)] = in_array($hak, $punya, true);
            }
        }
    }

    /** Semua peran kecuali super admin (selalu semua hak). */
    private function peranDapatDiatur()
    {
        return Role::with('permissions')->where('guard_name', 'web')->where('name', '!=', 'super_admin')->orderBy('id')->get();
    }

    public function simpan(): void
    {
        $this->izin();
        $semua = array_keys(Katalog::semua());
        $berubah = [];

        DB::transaction(function () use ($semua, &$berubah) {
            foreach ($this->peranDapatDiatur() as $r) {
                $baru = collect($this->matriks[$r->id] ?? [])->filter()->keys()->map(fn ($k) => str_replace('__', '.', (string) $k))->intersect($semua)->values()->all();
                $lama = $r->permissions->pluck('name')->all();
                $tambah = array_values(array_diff($baru, $lama));
                $cabut = array_values(array_diff($lama, $baru));
                if ($tambah || $cabut) {
                    $r->syncPermissions($baru);
                    $berubah[$r->name] = ['ditambah' => $tambah, 'dicabut' => $cabut];
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        if ($berubah) {
            activity()->causedBy($this->petugas())->withProperties($berubah)->log('Hak akses peran diubah');
        }
        $this->muat();
        $this->pesan = $berubah ? 'Hak akses disimpan untuk: '.collect(array_keys($berubah))->map(fn ($n) => Katalog::labelPeran($n))->join(', ').'.' : 'Tidak ada perubahan.';
    }

    public function tambahPeran(): void
    {
        $this->izin();
        $this->peranBaru = trim(preg_replace('/\s+/', ' ', $this->peranBaru));
        $this->validate([
            'peranBaru' => ['required', 'string', 'min:3', 'max:60', function ($a, $v, $gagal) {
                $label = collect(Role::where('guard_name', 'web')->pluck('name'))->map(fn ($n) => mb_strtolower(Katalog::labelPeran($n)));
                if (Role::where('name', $v)->where('guard_name', 'web')->exists() || $label->contains(mb_strtolower($v))) {
                    $gagal('Nama peran ini sudah ada.');
                }
            }],
            'salinDari' => ['nullable', 'string'],
        ], ['peranBaru.required' => 'Tulis nama peran.', 'peranBaru.min' => 'Nama peran minimal 3 huruf.']);

        $r = Role::create(['name' => $this->peranBaru, 'guard_name' => 'web']);
        if ($this->salinDari !== '' && ($asal = Role::findByName($this->salinDari, 'web'))) {
            $r->syncPermissions($this->salinDari === 'super_admin' ? array_keys(Katalog::semua()) : $asal->permissions);
        }
        activity()->causedBy($this->petugas())->withProperties(['peran' => $r->name, 'salin_dari' => $this->salinDari ?: null])->log('Peran dibuat');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->pesan = "Peran \"{$r->name}\" dibuat. Centang hak aksesnya di tabel, lalu tetapkan ke akun di menu Pengguna.";
        $this->peranBaru = '';
        $this->salinDari = '';
        $this->muat();
    }

    public function hapusPeran(string $nama): void
    {
        $this->izin();
        $r = Role::findByName($nama, 'web');
        if (Katalog::peranSistem($nama)) {
            $this->pesan = 'Peran bawaan tidak bisa dihapus; cabut hak aksesnya bila tidak dipakai.';

            return;
        }
        if (($n = DB::table(config('permission.table_names.model_has_roles'))->where('role_id', $r->id)->count()) > 0) {
            $this->pesan = "Peran \"{$nama}\" masih dipakai {$n} akun. Lepaskan dulu di menu Pengguna.";

            return;
        }
        $r->delete();
        activity()->causedBy($this->petugas())->withProperties(['peran' => $nama])->log('Peran dihapus');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->pesan = "Peran \"{$nama}\" dihapus.";
        $this->muat();
    }

    /** Kunci aman untuk wire:model (titik dibaca Livewire sebagai tingkat bersarang). */
    public static function kunci(string $hak): string
    {
        return str_replace('.', '__', $hak);
    }

    private function izin(): void
    {
        abort_unless($this->petugas()->can('hakakses.atur'), 403);
    }

    public function render()
    {
        $tabel = config('permission.table_names.model_has_roles');
        $peran = Role::where('guard_name', 'web')->orderBy('id')->get(['id', 'name'])->map(fn ($r) => [
            'id' => $r->id,
            'nama' => $r->name,
            'label' => Katalog::labelPeran($r->name),
            'sistem' => Katalog::peranSistem($r->name),
            'akun' => DB::table($tabel)->where('role_id', $r->id)->count(),
        ]);

        return view('livewire.admin.hak-akses', [
            'peran' => $peran,
            'daftar' => Katalog::DAFTAR,
        ]);
    }
}
