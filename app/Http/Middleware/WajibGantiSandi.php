<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Petugas dengan kata sandi awal (NIP) wajib menggantinya sebelum memakai PANADA. */
class WajibGantiSandi
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user('web')?->wajib_ganti_sandi) {
            return redirect()->route('petugas.ganti-sandi');
        }

        return $next($request);
    }
}
