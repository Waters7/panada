<x-layouts::panada title="Masuk Lulusan">
    <section class="min-h-[calc(100vh-64px)] bg-cream grid md:grid-cols-2">
        <div class="hidden md:flex flex-col items-center justify-center gap-8 p-10"><img src="{{ asset('img/panada-lencana.svg') }}" alt="" class="w-full max-w-[380px]"><span class="bg-white rounded-2xl px-4 py-3"><img src="{{ asset('img/slogan-bbb.png') }}" alt="Bergerak, Inovatif, Berdampak – Menuju Keunggulan Asia Pasifik 2039" class="w-full max-w-[360px] h-auto"></span></div>
        <div class="flex items-start md:items-center justify-center p-4 sm:p-8">
            <form method="POST" action="{{ route('lulusan.masuk.kirim') }}" class="card w-full max-w-[440px] p-6 sm:p-8 space-y-5" novalidate>
                @csrf
                @include('partials.pilih-masuk', ['aktif' => 'lulusan'])
                <div>
                    <h1 class="font-serif font-bold text-[32px]">Masuk Lulusan</h1>
                    <p class="text-body mt-1">Untuk lulusan yang tercantum di SK yudisium.</p>
                </div>
                <div>
                    <label for="nim" class="lbl">NIM</label>
                    <input id="nim" name="nim" value="{{ old('nim', request('nim')) }}" class="field" inputmode="numeric" autocomplete="username" required
                        @error('nim') aria-invalid="true" aria-describedby="nim-err" @enderror>
                </div>
                @php
                    $lama = old('tanggal_lahir') ? explode('-', old('tanggal_lahir')) : [null, null, null];
                    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                @endphp
                <fieldset>
                    <legend class="lbl">Tanggal lahir <span class="font-normal text-muted">(sesuai KTP)</span></legend>
                    <div class="grid grid-cols-[1fr_1.7fr_1.3fr] gap-2">
                        <div>
                            <label for="lahir_tgl" class="text-[13px] text-muted">Tanggal</label>
                            <select id="lahir_tgl" name="lahir_tgl" class="field px-2" required>
                                <option value="">—</option>
                                @for ($i = 1; $i <= 31; $i++)<option value="{{ $i }}" @selected((int) old('lahir_tgl', $lama[2] ?? 0) === $i)>{{ $i }}</option>@endfor
                            </select>
                        </div>
                        <div>
                            <label for="lahir_bln" class="text-[13px] text-muted">Bulan</label>
                            <select id="lahir_bln" name="lahir_bln" class="field px-2" required>
                                <option value="">—</option>
                                @foreach ($bulan as $i => $nb)<option value="{{ $i + 1 }}" @selected((int) old('lahir_bln', $lama[1] ?? 0) === $i + 1)>{{ $nb }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label for="lahir_thn" class="text-[13px] text-muted">Tahun</label>
                            <input id="lahir_thn" name="lahir_thn" value="{{ old('lahir_thn', $lama[0]) }}" class="field px-3" inputmode="numeric" pattern="\d{4}" maxlength="4" placeholder="2002" required autocomplete="bday-year">
                        </div>
                    </div>
                    @error('tanggal_lahir') <p class="err mt-2">{{ $message }}</p> @enderror
                </fieldset>
                @error('nim') <p id="nim-err" class="err" role="alert">{{ $message }}</p> @enderror
                <button class="btn-primary w-full min-h-[54px] text-[17px]">Masuk</button>
                <p class="text-[14px] text-warn-ink bg-warn-bg rounded-xl px-4 py-3">5 kali salah dalam 15 menit akan mengunci sementara. Tidak bisa masuk? <a href="{{ route('bantuan', ['masalah' => 'login']) }}" class="underline font-bold">Minta bantuan</a>.</p>
                @if (app()->environment('local'))
                    <p class="text-[13px] text-muted">Uji coba lokal (data fiktif): NIM 711430122002, tanggal lahir 22 Juli 2002 (pilih 22 · Juli · 2002).</p>
                @endif
            </form>
        </div>
        <div class="md:hidden flex justify-center px-4 pb-8"><span class="bg-white rounded-2xl px-4 py-3"><img src="{{ asset('img/slogan-bbb.png') }}" alt="Bergerak, Inovatif, Berdampak – Menuju Keunggulan Asia Pasifik 2039" class="w-full max-w-[300px] h-auto"></span></div>
    </section>
</x-layouts::panada>
