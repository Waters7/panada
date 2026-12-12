<x-layouts::panada title="Buku Alumni">
<div class="bg-navy-band text-white">
    <div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <h1 class="font-serif font-bold text-[34px] sm:text-[44px] leading-tight">Rak Buku Alumni</h1>
        <p class="mt-2 text-[17px] text-white/80 max-w-[640px]">Satu buku untuk setiap angkatan lulusan. Pilih buku untuk membukanya; tiap halaman memuat 3 alumni, dengan penanda per program studi.</p>
        <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-6 items-end">
            @forelse ($rak as $b)
                @php $ada = $b['jumlah'] > 0 && (! $b['buku'] || $b['buku']->terbit || $pengelola || auth('web')->check()); @endphp
                @if ($ada)
                    <a href="{{ route('buku.baca', $b['tahun']) }}" class="group text-left no-underline text-white">
                @else
                    <div class="text-left opacity-50 cursor-not-allowed" aria-disabled="true">
                @endif
                    <div class="relative aspect-[3/4] rounded-r-xl rounded-l-sm {{ $ada ? 'bg-teal group-hover:-translate-y-2 group-hover:-rotate-1' : 'bg-navy' }} shadow-[6px_8px_0_rgba(0,0,0,.25)] border-l-[10px] border-navy-deep p-4 flex flex-col justify-between transition">
                        <img src="{{ asset('img/panada-ikon.svg') }}" alt="" class="w-14 h-14 rounded-xl bg-cream">
                        <div><p class="font-serif font-bold text-[30px] leading-none">{{ $b['tahun'] }}</p><p class="font-head font-bold text-[13px] mt-1">Buku Alumni</p></div>
                    </div>
                    <p class="mt-3 font-head font-bold text-[15px]">Lulusan {{ $b['tahun'] }}</p>
                    <p class="text-[13px] text-white/70">
                        @if (! $b['jumlah']) Data belum diimpor
                        @elseif ($b['buku'] && ! $b['buku']->terbit) {{ $b['jumlah'] }} alumni · belum terbit
                        @else {{ $b['jumlah'] }} alumni · {{ (int) ceil($b['jumlah'] / 3) }}+ halaman
                        @endif
                    </p>
                @if ($ada) </a> @else </div> @endif
            @empty
                <p class="text-white/80">Belum ada data lulusan.</p>
            @endforelse
        </div>
        <div class="mt-3 h-3 rounded-full bg-navy-deep"></div>
    </div>
</div>

@if ($pengelola)
    <div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-8 space-y-4">
        <h2 class="font-head font-extrabold text-[20px]">Pengaturan buku (Bagian Akademik)</h2>
        @foreach ($rak->where('jumlah', '>', 0) as $b)
            <form method="POST" action="{{ route('buku.simpan', $b['tahun']) }}" class="card p-5 space-y-3">
                @csrf
                <h3 class="font-head font-bold">Lulusan {{ $b['tahun'] }}</h3>
                <div><label for="j{{ $b['tahun'] }}" class="lbl">Judul</label><input id="j{{ $b['tahun'] }}" name="judul" class="field" value="{{ $b['buku']?->judul ?? 'Buku Alumni Lulusan '.$b['tahun'] }}"></div>
                <div><label for="s{{ $b['tahun'] }}" class="lbl">Sambutan direktur (opsional, tampil setelah sampul)</label><textarea id="s{{ $b['tahun'] }}" name="sambutan" rows="5" maxlength="2500" class="field">{{ $b['buku']?->sambutan }}</textarea></div>
                <label class="flex gap-3 items-center"><input type="hidden" name="terbit" value="0"><input type="checkbox" name="terbit" value="1" class="w-5 h-5 accent-teal" @checked(! $b['buku'] || $b['buku']->terbit)> Terbit (bisa dibuka alumni)</label>
                @error('sambutan') <p class="err">{{ $message }}</p> @enderror
                <button class="btn-primary btn-sm">Simpan</button>
            </form>
        @endforeach
    </div>
@endif
</x-layouts::panada>
