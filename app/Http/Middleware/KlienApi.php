<?php

namespace App\Http\Middleware;

use App\Models\KlienIntegrasi;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/** Memeriksa token, IP, izin, dan batas permintaan aplikasi lain; setiap permintaan bertoken sah dicatat. */
class KlienApi
{
    private const PER_MENIT = 120;

    public function handle(Request $request, Closure $next, string $izin): Response
    {
        $gagal = 'api-gagal:'.$request->ip();
        if (RateLimiter::tooManyAttempts($gagal, 20)) {
            return $this->galat('Terlalu banyak token salah. Coba lagi nanti.', 429, RateLimiter::availableIn($gagal));
        }

        $klien = ($token = $request->bearerToken()) ? KlienIntegrasi::cariToken($token) : null;
        if (! $klien || ! $klien->berlaku()) {
            RateLimiter::hit($gagal, 300);

            return $this->galat('Token tidak sah, tidak aktif, atau kedaluwarsa.', 401);
        }

        $batas = 'api-klien:'.$klien->id;
        if ($klien->alamat_ip && ! IpUtils::checkIp((string) $request->ip(), $klien->alamat_ip)) {
            $jawaban = $this->galat('Alamat IP ini tidak terdaftar untuk token tersebut.', 403);
        } elseif (! in_array($izin, $klien->izin, true)) {
            $jawaban = $this->galat("Token tidak punya izin {$izin}.", 403);
        } elseif (! RateLimiter::attempt($batas, self::PER_MENIT, fn () => true)) {
            $jawaban = $this->galat('Melebihi '.self::PER_MENIT.' permintaan per menit.', 429, RateLimiter::availableIn($batas));
        } else {
            $jawaban = $next($request);
        }

        DB::table('log_integrasi')->insert(['klien_id' => $klien->id, 'alamat' => mb_substr($request->getRequestUri(), 0, 255),
            'kode_jawaban' => $jawaban->getStatusCode(), 'ip' => $request->ip(), 'terjadi_at' => now()]);
        KlienIntegrasi::whereKey($klien->id)->toBase()->update(['terakhir_dipakai_at' => now()]);

        $jawaban->headers->set('Cache-Control', 'no-store, private');
        $jawaban->headers->set('X-Content-Type-Options', 'nosniff');

        return $jawaban;
    }

    private function galat(string $pesan, int $kode, ?int $tunggu = null): JsonResponse
    {
        return response()->json(['pesan' => $pesan], $kode, $tunggu ? ['Retry-After' => $tunggu] : []);
    }
}
