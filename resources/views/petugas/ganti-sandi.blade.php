<x-layouts::panada title="Ganti Kata Sandi">
<div class="max-w-[520px] mx-auto px-4 py-10">
    <form method="POST" action="{{ route('petugas.ganti-sandi.simpan') }}" class="card p-6 space-y-4">
        @csrf
        <div>
            <h1 class="font-serif font-bold text-[28px] leading-tight">Ganti kata sandi awal</h1>
            <p class="text-body mt-1">Halo {{ rtrim(auth()->user()->name, '.') }}. Anda masuk dengan kata sandi awal (NIP). Demi keamanan data lulusan, buat kata sandi baru sebelum melanjutkan.</p>
        </div>
        <div>
            <label for="gsBaru" class="lbl">Kata sandi baru</label>
            <input id="gsBaru" name="password" type="password" class="field" autocomplete="new-password" required>
            <p class="text-[14px] text-muted mt-1">{{ app()->isProduction() ? 'Minimal 12 karakter, berisi huruf besar, huruf kecil, angka, dan simbol (mis. !@#?).' : 'Minimal 8 karakter.' }} Jangan memakai NIP atau tanggal lahir.</p>
            @error('password') <p class="err mt-2">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="gsUlang" class="lbl">Ulangi kata sandi baru</label>
            <input id="gsUlang" name="password_confirmation" type="password" class="field" autocomplete="new-password" required>
        </div>
        <button class="btn-primary w-full">Simpan kata sandi</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="text-center mt-4">@csrf<button class="underline text-[14px] min-h-[44px]">Keluar</button></form>
</div>
</x-layouts::panada>
