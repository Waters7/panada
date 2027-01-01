{{-- Panduan langkah demi langkah petugas. Isi: App\Support\PanduanPetugas; perilaku: resources/js/panduan.js. Dibuka lewat $dispatch('buka-panduan'). --}}
@php($panduan = \App\Support\PanduanPetugas::untuk(auth('web')->user()))
@if ($panduan)
<div x-data="panduanPetugas(@js($panduan), @js(request()->route()?->getName()), {{ auth('web')->id() }})" x-on:buka-panduan.window="buka()" class="print:hidden">
    <template x-if="kotak"><div :style="kotak" class="fixed z-40 pointer-events-none rounded-xl border-[3px] border-lime shadow-[0_0_0_3px_var(--color-navy)]" aria-hidden="true"></div></template>

    <section x-ref="panel" x-show="mode !== 'tutup'" x-cloak tabindex="-1" role="dialog" aria-labelledby="panduanJudul"
             class="fixed z-40 inset-x-3 bottom-3 sm:inset-x-auto sm:w-[380px] card p-4 sm:p-5 shadow-2xl border-2 !border-teal max-h-[70vh] overflow-y-auto outline-none"
             :class="kiri ? 'sm:left-5' : 'sm:right-5'">
        <div class="flex items-start gap-3">
            <div class="flex-1 min-w-0">
                <p x-show="mode === 'jalan'" class="text-[14px] text-muted"><span x-text="aktif?.judul"></span>, langkah <span x-text="ke + 1"></span> dari <span x-text="aktif?.langkah.length"></span></p>
                <h2 id="panduanJudul" class="font-head font-extrabold text-[19px] leading-snug" x-text="mode === 'jalan' ? langkah?.judul : 'Mau mengerjakan apa?'"></h2>
            </div>
            <button type="button" x-on:click="tutup()" class="shrink-0 -mt-1 -mr-1 min-h-[44px] px-2 text-[15px] underline">Tutup</button>
        </div>

        <ul x-show="mode === 'pilih'" class="mt-3 space-y-2">
            @foreach ($panduan as $i => $p)
                <li><button type="button" x-on:click="pilih(daftar[{{ $i }}])" class="w-full text-left rounded-xl border border-line px-4 py-3 min-h-[44px] hover:border-teal hover:bg-cream">
                    <span class="block font-head font-bold text-[16px]">{{ $p['judul'] }}</span><span class="block text-[14px] text-muted">{{ $p['ket'] }}</span></button></li>
            @endforeach
        </ul>

        <div x-show="mode === 'jalan'" class="mt-2 space-y-4">
            <div aria-live="polite" class="text-[15px] text-body space-y-2">
                <p x-text="langkah?.isi"></p>
                <p x-show="disini && !ada" class="rounded-xl bg-warn-bg text-warn-ink px-3 py-2" x-text="langkah?.tiada || 'Bagian ini sedang tidak tampil di halaman.'"></p>
                <p x-show="langkah && !disini" class="rounded-xl bg-warn-bg text-warn-ink px-3 py-2">
                    <span x-show="langkah?.lewat">Langkah ini ada di halaman lulusan. Pilih dulu satu lulusan dari daftar.</span><span x-show="!langkah?.lewat">Langkah ini ada di halaman lain.</span>
                    <a :href="langkah?.url" class="underline font-semibold inline-flex items-center min-h-[44px]">Buka halamannya</a></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" x-show="ke > 0" x-on:click="pindah(ke - 1)" class="btn-outline btn-sm">Kembali</button>
                <button type="button" x-show="!akhir && (disini || !langkah?.lewat)" x-on:click="pindah(ke + 1)" class="btn-primary btn-sm">Lanjut</button>
                <button type="button" x-show="akhir" x-on:click="tutup()" class="btn-primary btn-sm">Selesai</button>
                <button type="button" x-on:click="lain()" class="ml-auto min-h-[44px] px-1 text-[14px] underline">Panduan lain</button>
            </div>
        </div>
    </section>
</div>
@endif
