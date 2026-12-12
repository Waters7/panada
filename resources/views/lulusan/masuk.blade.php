<x-layouts::panada title="Masuk Lulusan">
    <section class="min-h-[calc(100vh-64px)] bg-cream grid md:grid-cols-2">
        <div class="hidden md:flex items-center justify-center p-10"><img src="{{ asset('img/panada-lencana.svg') }}" alt="" class="w-full max-w-[420px]"></div>
        <div class="flex items-start md:items-center justify-center p-4 sm:p-8">
            <form method="POST" action="{{ route('lulusan.masuk.kirim') }}" class="card w-full max-w-[440px] p-6 sm:p-8 space-y-5" novalidate>
                @csrf
                <img src="{{ asset('img/panada-lencana.svg') }}" alt="" class="md:hidden w-36 mx-auto -mt-2">
                <div>
                    <h1 class="font-serif font-bold text-[32px]">Masuk Lulusan</h1>
                    <p class="text-body mt-1">Untuk lulusan yang tercantum di SK yudisium.</p>
                </div>
                <div>
                    <label for="nim" class="lbl">NIM</label>
                    <input id="nim" name="nim" value="{{ old('nim') }}" class="field" inputmode="numeric" autocomplete="username" required
                        @error('nim') aria-invalid="true" aria-describedby="nim-err" @enderror>
                </div>
                <div>
                    <label for="tanggal_lahir" class="lbl">Tanggal lahir</label>
                    <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir') }}" class="field" required max="{{ now()->toDateString() }}">
                    <p class="text-[14px] text-muted mt-1">Sesuai KTP.</p>
                    @error('tanggal_lahir') <p class="err mt-2">{{ $message }}</p> @enderror
                </div>
                @error('nim') <p id="nim-err" class="err" role="alert">{{ $message }}</p> @enderror
                <button class="btn-primary w-full min-h-[54px] text-[17px]">Masuk</button>
                <p class="text-[14px] text-warn-ink bg-warn-bg rounded-xl px-4 py-3">5 kali salah dalam 15 menit akan mengunci sementara. Lupa data? Hubungi admin jurusan.</p>
                @if (app()->environment('local'))
                    <p class="text-[13px] text-muted">Uji coba lokal (data fiktif): NIM 711430122002, tanggal lahir 22 Juli 2002.</p>
                @endif
            </form>
        </div>
    </section>
</x-layouts::panada>
