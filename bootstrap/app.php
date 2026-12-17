<?php

use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\KlienApi;
use App\Http\Middleware\Petugas;
use App\Http\Middleware\WajibDuaFaktor;
use App\Http\Middleware\WajibGantiSandi;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'klienApi' => KlienApi::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'petugas' => Petugas::class,
            'wajib2fa' => WajibDuaFaktor::class,
            'wajibGantiSandi' => WajibGantiSandi::class,
        ]);

        // Lulusan yang belum masuk diarahkan ke halaman masuk lulusan, petugas ke /login.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('lulusan/*', 'lulusan', 'buku-alumni', 'buku-alumni/*')
            ? route('lulusan.masuk')
            : route('login'));

        // Sudah masuk lalu membuka halaman masuk: lulusan ke draft, petugas ke dasbor.
        $middleware->redirectUsersTo(fn () => auth('lulusan')->check() && ! auth('web')->check()
            ? route('lulusan.draft')
            : route('admin.dasbor'));

        $middleware->web(append: [HeaderKeamanan::class]);

        // Di belakang reverse proxy kampus (nginx/HAProxy) agar IP & HTTPS terbaca benar.
        $middleware->trustProxies(at: env('PANADA_TRUSTED_PROXIES', '127.0.0.1'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
