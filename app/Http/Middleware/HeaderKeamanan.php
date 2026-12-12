<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan dasar untuk semua halaman web PANADA. */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $r = $next($request);
        $h = $r->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        // Halaman berisi data pribadi tidak boleh disimpan cache bersama (proxy kampus).
        if (auth('web')->check() || auth('lulusan')->check()) {
            $h->set('Cache-Control', $h->get('Cache-Control') && str_contains($h->get('Cache-Control'), 'private') ? $h->get('Cache-Control') : 'private, no-store');
        }

        return $r;
    }
}
