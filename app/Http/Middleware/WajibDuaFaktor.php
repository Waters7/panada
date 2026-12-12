<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Petugas wajib mengaktifkan 2FA (CLAUDE.md: Auth petugas wajib 2FA) sebelum memakai menu admin.
 * Bisa dimatikan lewat PANADA_WAJIB_2FA=false hanya untuk uji coba lokal.
 */
class WajibDuaFaktor
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user('web');

        if (config('panada.wajib_2fa') && $u && ! $u->two_factor_confirmed_at) {
            return redirect()->route('security.edit')
                ->with('status', 'Aktifkan autentikasi dua faktor (2FA) sebelum memakai menu petugas PANADA.');
        }

        return $next($request);
    }
}
