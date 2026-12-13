<x-layouts::panada title="Masuk Petugas">
    <section class="min-h-[calc(100vh-64px)] bg-cream grid md:grid-cols-2">
        <div class="hidden md:flex flex-col items-center justify-center gap-8 p-10"><img src="{{ asset('img/panada-lencana.svg') }}" alt="" class="w-full max-w-[380px]"><span class="bg-white rounded-2xl px-4 py-3"><img src="{{ asset('img/slogan-bbb.png') }}" alt="Bergerak, Inovatif, Berdampak – Menuju Keunggulan Asia Pasifik 2039" class="w-full max-w-[360px] h-auto"></span></div>
        <div class="flex items-start md:items-center justify-center p-4 sm:p-8">
            <form method="POST" action="{{ route('login.store') }}" class="card w-full max-w-[440px] p-6 sm:p-8 space-y-5" novalidate>
                @csrf
                @include('partials.pilih-masuk', ['aktif' => 'petugas'])
                <div>
                    <h1 class="font-serif font-bold text-[32px]">Masuk Petugas</h1>
                    <p class="text-body mt-1">Untuk staf akademik, jurusan, tracer, dan pimpinan.</p>
                </div>
                @if (session('status'))<p class="ok" role="status">{{ session('status') }}</p>@endif
                <div>
                    <label for="login" class="lbl">NIP atau email</label>
                    <input id="login" name="login" value="{{ old('login') }}" class="field" type="text" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" autocomplete="username" required autofocus
                        @error('login') aria-invalid="true" aria-describedby="login-err" @enderror>
                    <p class="text-[14px] text-muted mt-1">NIP 18 digit (spasi boleh) atau email akun petugas.</p>
                </div>
                <div x-data="{ lihat: false }">
                    <div class="flex items-baseline justify-between gap-3">
                        <label for="password" class="lbl">Kata sandi</label>
                        @if (Route::has('password.request'))<a href="{{ route('password.request') }}" class="text-[14px] underline">Lupa kata sandi?</a>@endif
                    </div>
                    <div class="relative">
                        <input id="password" name="password" :type="lihat ? 'text' : 'password'" type="password" class="field pr-14" autocomplete="current-password" required>
                        <button type="button" @click="lihat = !lihat" class="absolute right-1 top-1/2 -translate-y-1/2 min-h-[44px] min-w-[44px] text-[13px] underline" x-text="lihat ? 'Sembunyi' : 'Lihat'">Lihat</button>
                    </div>
                    <p class="text-[14px] text-muted mt-1">Pertama kali masuk: pakai kata sandi awal dari super admin (bawaan = NIP), lalu wajib diganti.</p>
                    @error('password') <p class="err mt-2">{{ $message }}</p> @enderror
                </div>
                @error('login') <p id="login-err" class="err" role="alert">{{ $message }}</p> @enderror
                <label class="flex items-center gap-2 min-h-[44px]"><input type="checkbox" name="remember" value="1" class="size-5" @checked(old('remember'))> Ingat saya di perangkat ini</label>
                <button class="btn-primary w-full min-h-[54px] text-[17px]">Masuk</button>
                <p class="text-[14px] text-muted">Akun petugas dibuat oleh super admin. Lupa kata sandi? Minta super admin menyetel ulang.</p>
            </form>
        </div>
        <div class="md:hidden flex justify-center px-4 pb-8"><span class="bg-white rounded-2xl px-4 py-3"><img src="{{ asset('img/slogan-bbb.png') }}" alt="Bergerak, Inovatif, Berdampak – Menuju Keunggulan Asia Pasifik 2039" class="w-full max-w-[300px] h-auto"></span></div>
    </section>
</x-layouts::panada>
