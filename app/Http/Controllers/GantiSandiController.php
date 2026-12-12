<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Ganti kata sandi awal (= NIP) pada login pertama petugas. */
class GantiSandiController extends Controller
{
    public function form(Request $request): View|RedirectResponse
    {
        return $request->user()->wajib_ganti_sandi ? view('petugas.ganti-sandi') : redirect()->route('admin.dasbor');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $u = $request->user();
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults(), function ($a, $v, $gagal) use ($u) {
                if ($u->nip && $v === $u->nip) {
                    $gagal('Kata sandi baru tidak boleh sama dengan NIP.');
                }
                if (Hash::check($v, $u->password)) {
                    $gagal('Kata sandi baru harus berbeda dari kata sandi awal.');
                }
            }],
        ], [
            'password.required' => 'Isi kata sandi baru.',
            'password.confirmed' => 'Ulangi kata sandi harus sama.',
        ]);

        $u->forceFill(['password' => $request->input('password'), 'wajib_ganti_sandi' => false])->save();
        Auth::logoutOtherDevices($request->input('password'));
        activity()->causedBy($u)->performedOn($u)->log('Kata sandi awal diganti');

        return redirect()->route('admin.dasbor')->with('pesan', 'Kata sandi diganti. Berikutnya aktifkan 2FA bila diminta.');
    }
}
