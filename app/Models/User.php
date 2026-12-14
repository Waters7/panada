<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Petugas PANADA. Peran (spatie): super_admin, admin_direktorat, admin_jurusan (punya jurusan_id),
 * admin_tracer, pimpinan.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property int|null $jurusan_id
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'nip', 'email', 'password', 'jurusan_id', 'wajib_ganti_sandi'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public const PERAN = [
        'super_admin' => 'Super Admin',
        'admin_direktorat' => 'Admin Direktorat (Akademik)',
        'admin_jurusan' => 'Admin Jurusan',
        'admin_tracer' => 'Admin Tracer',
        'pimpinan' => 'Pimpinan',
    ];

    protected string $guard_name = 'web';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'wajib_ganti_sandi' => 'boolean',
        ];
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    /** Akademik penuh: ubah tahap & koreksi setelah Tercetak (hak akses "tahap.ubah", lihat App\Support\HakAkses). */
    public function akademik(): bool
    {
        return $this->can('tahap.ubah');
    }

    /** Tanpa hak "jurusan.semua", petugas hanya melihat data jurusan pada akunnya (tanpa jurusan: tidak melihat apa pun). */
    public function terbatasJurusan(): bool
    {
        return ! $this->can('jurusan.semua');
    }

    /**
     * Batasi query lulusan sesuai peran.
     *
     * @param  Builder<Lulusan>  $q
     * @return Builder<Lulusan>
     */
    public function batasiLulusan(Builder $q): Builder
    {
        if ($this->terbatasJurusan()) {
            $q->whereHas('prodi', fn ($p) => $p->where('jurusan_id', $this->jurusan_id ?? 0));
        }

        return $q;
    }

    public function namaPeran(): string
    {
        return $this->getRoleNames()->map(fn ($r) => self::PERAN[$r] ?? $r)->implode(', ');
    }

    /** @return array{tipe: string, id: int, nama: string} */
    public function pelaku(): array
    {
        return ['tipe' => 'user', 'id' => $this->id, 'nama' => $this->name];
    }

    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
