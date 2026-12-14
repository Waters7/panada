<?php

namespace App\Providers;

use App\Models\User;
use App\Support\PengaturanNotifikasi;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Super admin selalu boleh semua hak akses (tidak bisa terkunci dari halaman Hak Akses).
        Gate::before(fn ($user) => $user instanceof User && $user->hasRole('super_admin') ? true : null);

        // SMTP & gateway WA dari menu Pengaturan Notifikasi (menimpa .env bila diisi).
        try {
            PengaturanNotifikasi::terapkan();
        } catch (\Throwable $e) {
            // DB belum siap (mis. saat build image / migrasi pertama): tetap jalan dengan .env.
        }

        // Halaman publik saat pengumuman: banyak pengguna dari satu IP NAT kampus/operator.
        RateLimiter::for('cek-status', fn (Request $r) => [
            Limit::perMinute((int) config('panada.batas.cek_status_per_ip', 300))->by('ip:'.$r->ip()),
            Limit::perMinute(20)->by('nim:'.preg_replace('/\D/', '', (string) $r->query('nim')).'|'.$r->ip()),
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(8)          // kombinasi huruf + angka (tanpa wajib simbol/huruf besar)
                ->letters()
                ->numbers()
                ->uncompromised()
            : null,
        );
    }
}
