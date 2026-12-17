<x-layouts::panada title="Buku Alumni">
<div class="bg-navy-band text-white">
    <div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-10 sm:py-14">
        <h1 class="font-serif font-bold text-[34px] sm:text-[44px] leading-tight">Rak Buku Alumni</h1>
        <p class="mt-2 text-[17px] text-white/80 max-w-[640px]">Satu buku untuk setiap angkatan lulusan. Pilih buku untuk membukanya; tiap halaman memuat {{ \App\Services\BukuAlumniService::PER_HALAMAN }} alumni, dengan penanda per program studi.</p>
        <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-6 items-end">
            @forelse ($rak as $b)
                @php $ada = $b['jumlah'] > 0 && (! $b['buku'] || $b['buku']->terbit || $pengelola || auth('web')->check()); @endphp
                @if ($ada)
                    <a href="{{ route('buku.baca', array_filter([$b['tahun'], $b['gel']])) }}" class="group text-left no-underline text-white">
                @else
                    <div class="text-left opacity-50 cursor-not-allowed" aria-disabled="true">
                @endif
                    {{-- Sampul sama dengan halaman pertama buku (latar putih, logo Kemenkes Poltekkes Manado) --}}
                    <div class="@container relative aspect-[3/4] rounded-r-xl rounded-l-sm bpage-sampul {{ $ada ? 'group-hover:-translate-y-2 group-hover:-rotate-1' : '' }} shadow-[6px_8px_0_rgba(0,0,0,.25)] border-l-[10px] border-navy-deep transition overflow-hidden">
                        <div class="absolute inset-0 flex flex-col items-center text-center px-[8cqw] pt-[14cqw] pb-[6cqw]">
                            <img src="{{ asset('img/kemenkes-poltekkes.png') }}" alt="Kemenkes Poltekkes Manado" class="w-[80cqw] h-auto">
                            <div class="h-[0.8cqw] w-[24cqw] bg-teal mt-[10cqw]"></div>
                            <p class="mt-[6cqw] font-serif font-bold text-[12cqw] leading-none text-navy">Buku Alumni</p>
                            @if ($b['tahunAkademik'])<p class="mt-[3.5cqw] font-head font-semibold text-[4.4cqw] text-navy">Tahun Akademik {{ $b['tahunAkademik'] }}</p>@endif
                            <p class="mt-[2.5cqw] font-serif font-bold text-[8cqw] leading-none text-teal">{{ $b['tahun'] }}</p>
                            @if ($b['gel'])<p class="mt-[2.5cqw] font-head font-bold text-[4.6cqw] text-navy">Gelombang {{ $b['gel'] }}</p>@endif
                            <div class="mt-auto w-full flex items-end justify-between gap-[4cqw]">
                                <div class="text-left"><p class="text-[3cqw] text-muted leading-none">powered by</p><img src="{{ asset('img/panada.svg') }}" alt="PANADA" class="h-[8cqw] w-auto mt-[1cqw]"></div>
                                <img src="{{ asset('img/slogan-bbb.png') }}" alt="Bergerak, Inovatif, Berdampak" class="h-[11cqw] w-auto">
                            </div>
                        </div>
                    </div>
                    <p class="mt-3 font-head font-bold text-[15px]">{{ $b['label'] }}</p>
                    @if ($b['wisuda'])<p class="text-[13px] text-white/70">{{ $b['wisuda'] }}</p>@endif
                    <p class="text-[13px] text-white/70">
                        @if (! $b['jumlah']) Data belum diimpor
                        @elseif ($b['buku'] && ! $b['buku']->terbit) {{ $b['jumlah'] }} alumni · belum terbit
                        @else {{ $b['jumlah'] }} alumni · {{ (int) ceil($b['jumlah'] / \App\Services\BukuAlumniService::PER_HALAMAN) }}+ halaman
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
        <form method="POST" action="{{ route('buku.direktur') }}" enctype="multipart/form-data" class="card p-5 space-y-3">
            @csrf
            <h3 class="font-head font-bold">Halaman sambutan direktur (semua buku)</h3>
            <p class="text-[14px] text-muted">Tampil setelah sampul: foto direktur, teks sambutan (diisi per buku di bawah), lalu nama dan jabatan.</p>
            <div class="flex flex-wrap gap-4 items-start">
                @if ($direktur['foto'])
                    <img src="{{ $direktur['foto'] }}" alt="Foto direktur" class="w-[96px] aspect-[3/4] object-cover rounded-lg border border-line">
                @else
                    <div class="w-[96px] aspect-[3/4] rounded-lg bg-cream flex items-center justify-center text-[13px] text-muted text-center p-2">Belum ada foto</div>
                @endif
                <div class="flex-1 min-w-[220px] space-y-3">
                    <div><label for="fDir" class="lbl">Foto direktur (JPG/PNG, tegak 3:4)</label><input id="fDir" type="file" name="foto" accept="image/jpeg,image/png" class="text-[14px] w-full"></div>
                    @error('foto') <p class="err">{{ $message }}</p> @enderror
                    @if ($direktur['foto'])
                        <label class="flex gap-3 items-center min-h-[44px]"><input type="hidden" name="hapus_foto" value="0"><input type="checkbox" name="hapus_foto" value="1" class="w-5 h-5 accent-teal"> Hapus foto</label>
                    @endif
                </div>
            </div>
            <div><label for="nDir" class="lbl">Nama direktur</label><input id="nDir" name="nama" class="field" value="{{ $namaDirektur }}" placeholder="{{ $direktur['nama'] ?? 'mis. Dr. Nama Direktur, M.Si.' }}">
                <p class="text-[13px] text-muted mt-1">Kosongkan untuk memakai penanda tangan direktur aktif di Data Master.</p></div>
            <div><label for="jDir" class="lbl">Jabatan</label><input id="jDir" name="jabatan" class="field" value="{{ $jabatanDirektur }}" placeholder="Direktur Poltekkes Kemenkes Manado"></div>
            @error('nama') <p class="err">{{ $message }}</p> @enderror
            <button class="btn-primary btn-sm">Simpan</button>
        </form>
        @foreach ($rak->where('jumlah', '>', 0)->unique('tahun') as $b)
            <form method="POST" action="{{ route('buku.simpan', $b['tahun']) }}" class="card p-5 space-y-3">
                @csrf
                <h3 class="font-head font-bold">Lulusan {{ $b['tahun'] }}</h3>
                <div><label for="j{{ $b['tahun'] }}" class="lbl">Judul</label><input id="j{{ $b['tahun'] }}" name="judul" class="field" value="{{ $b['buku']?->judul ?? 'Buku Alumni Lulusan '.$b['tahun'] }}"></div>
                <div><label for="s{{ $b['tahun'] }}" class="lbl">Teks sambutan direktur (tampil di halaman sambutan bersama foto direktur)</label><textarea id="s{{ $b['tahun'] }}" name="sambutan" rows="5" maxlength="2500" class="field">{{ $b['buku']?->sambutan }}</textarea></div>
                <label class="flex gap-3 items-center"><input type="hidden" name="terbit" value="0"><input type="checkbox" name="terbit" value="1" class="w-5 h-5 accent-teal" @checked(! $b['buku'] || $b['buku']->terbit)> Terbit (bisa dibuka alumni)</label>
                @error('sambutan') <p class="err">{{ $message }}</p> @enderror
                <button class="btn-primary btn-sm">Simpan</button>
            </form>
        @endforeach
    </div>
@endif
</x-layouts::panada>
