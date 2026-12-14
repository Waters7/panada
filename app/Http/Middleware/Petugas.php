<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Area petugas: akun web yang punya minimal satu peran (peran bawaan maupun buatan di menu Hak Akses). */
class Petugas
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        abort_unless($u instanceof User && $u->roles()->exists(), 403, 'Akun Anda belum diberi peran. Hubungi super admin.');

        return $next($request);
    }
}
