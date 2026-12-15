<?php

namespace App\Http\Controllers\Lulusan;

use App\Http\Controllers\Controller;
use App\Models\Lulusan;
use App\Support\Normalisasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Masuk lulusan dengan NIM + tanggal lahir. Dibatasi 5 percobaan / 15 menit per NIM dan per IP. */
class AuthController extends Controller
{
    public function form(): View|RedirectResponse
    {
        if (Auth::guard('lulusan')->check()) {
            return redirect()->route('lulusan.draft');
        }

        return view('lulusan.masuk');
    }

    public function masuk(Request $request): RedirectResponse
    {
        // Formulir memakai tiga isian (tanggal, bulan, tahun) agar tidak tertukar format bulan/hari browser.
        if (! $request->filled('tanggal_lahir') && $request->filled(['lahir_tgl', 'lahir_bln', 'lahir_thn'])) {
            [$t, $b, $y] = [(int) $request->input('lahir_tgl'), (int) $request->input('lahir_bln'), (int) $request->input('lahir_thn')];
            if (! checkdate($b, $t, $y)) {
                throw ValidationException::withMessages(['tanggal_lahir' => 'Tanggal lahir tidak ada di kalender. Periksa tanggal dan bulan.']);
            }
            $request->merge(['tanggal_lahir' => sprintf('%04d-%02d-%02d', $y, $b, $t)]);
        }

        $data = $request->validate([
            'nim' => ['required', 'string', 'max:20'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date_format' => 'Isi tanggal, bulan, dan tahun lahir.',
        ]);

        $nim = Normalisasi::nim($data['nim']);
        // Batas gagal per NIM ketat (menebak tanggal lahir satu orang), per IP longgar:
        // saat pengumuman banyak lulusan masuk dari satu IP NAT kampus / operator seluler.
        $detik = (int) config('panada.login_lulusan.kunci_menit', 15) * 60;
        $batas = [
            'lulusan-nim:'.$nim => (int) config('panada.login_lulusan.maks_percobaan', 5),
            'lulusan-ip:'.$request->ip() => (int) config('panada.login_lulusan.maks_per_ip', 60),
        ];

        foreach ($batas as $k => $maks) {
            if (RateLimiter::tooManyAttempts($k, $maks)) {
                $menit = (int) ceil(RateLimiter::availableIn($k) / 60);
                throw ValidationException::withMessages([
                    'nim' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit atau hubungi admin jurusan.",
                ]);
            }
        }

        $lulusan = $nim !== '' ? Lulusan::where('nim', $nim)->first() : null;

        if (! $lulusan || $lulusan->tanggal_lahir !== $data['tanggal_lahir']) {
            foreach (array_keys($batas) as $k) {
                RateLimiter::hit($k, $detik);
            }
            $sisa = max(0, reset($batas) - RateLimiter::attempts(array_key_first($batas)));

            throw ValidationException::withMessages([
                'nim' => 'NIM atau tanggal lahir tidak cocok.'.($sisa > 0 ? " Sisa {$sisa} percobaan." : ''),
            ]);
        }

        RateLimiter::clear(array_key_first($batas));

        Auth::guard('lulusan')->login($lulusan);
        $request->session()->regenerate();

        if (! $lulusan->terakhir_masuk_at) {
            $lulusan->catat('Pertama kali masuk', $lulusan->pelaku());
        }
        $lulusan->forceFill(['terakhir_masuk_at' => now()])->saveQuietly();

        // Datang dari tautan/QR (mis. isi tanda terima): kembali ke halaman itu.
        return redirect()->intended(route('lulusan.draft'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::guard('lulusan')->logout();
        $request->session()->forget('draft_token');
        $request->session()->regenerateToken();

        return redirect()->route('beranda')->with('pesan', 'Anda sudah keluar.');
    }
}
