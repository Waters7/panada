{{-- Menu samping kiri petugas (layar ≥ 1024 px). Bisa diciutkan jadi ikon; pilihan diingat di perangkat. --}}
@php($u = auth('web')->user())
<aside class="hidden lg:flex flex-col shrink-0 w-[264px] ciut:w-[76px] sticky top-[61px] h-[calc(100vh-61px)] bg-card border-r border-line transition-[width] duration-200" aria-label="Menu petugas">
    <div class="p-3 border-b border-line">
        <button type="button" x-data x-on:click="$dispatch('buka-cari')" title="Cari menu atau lulusan (Ctrl+K)"
                class="w-full min-h-[44px] flex items-center gap-2.5 px-3 rounded-xl border border-line bg-field text-muted text-[15px] hover:border-teal ciut:justify-center ciut:px-0">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
            <span class="flex-1 text-left ciut:sr-only">Cari…</span>
            <kbd class="text-[11px] font-sans border border-line rounded-md px-1.5 py-0.5 ciut:hidden">Ctrl K</kbd>
        </button>
        @if (\App\Support\PanduanPetugas::untuk($u))
            <button type="button" x-data x-on:click="$dispatch('buka-panduan')" title="Tuntun saya langkah demi langkah"
                    class="mt-2 w-full min-h-[44px] flex items-center gap-2.5 px-3 rounded-xl border border-line text-[15px] font-head font-semibold hover:border-teal ciut:justify-center ciut:px-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true"><path d="{{ \App\Support\MenuPetugas::IKON['bantuan'] }}"/></svg>
                <span class="ciut:sr-only">Tuntun saya</span>
            </button>
        @endif
    </div>

    <nav class="flex-1 overflow-y-auto p-3" aria-label="Navigasi petugas">
        @include('partials.menu-petugas', ['gaya' => 'samping'])
    </nav>

    <div class="border-t border-line p-3 space-y-2">
        <div class="flex items-center gap-3 px-1 ciut:justify-center">
            <span class="w-10 h-10 shrink-0 rounded-full bg-navy text-white font-bold flex items-center justify-center text-[14px]" aria-hidden="true">{{ $u->initials() }}</span>
            <div class="min-w-0 ciut:sr-only">
                <p class="font-semibold text-[14px] leading-tight truncate" title="{{ $u->name }}">{{ $u->name }}</p>
                <p class="text-[12px] text-muted leading-tight truncate" title="{{ $u->namaPeran() }}">{{ $u->namaPeran() }}{{ $u->jurusan ? ' · '.$u->jurusan->nama : '' }}</p>
            </div>
        </div>
        <div class="flex gap-2 ciut:flex-col">
            <form method="POST" action="{{ route('logout') }}" class="flex-1">@csrf
                <button class="w-full min-h-[44px] rounded-xl border border-line text-[14px] font-semibold hover:bg-cream flex items-center justify-center gap-2" title="Keluar">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                    <span class="ciut:sr-only">Keluar</span>
                </button>
            </form>
            <button type="button" class="min-h-[44px] min-w-[44px] rounded-xl border border-line hover:bg-cream flex items-center justify-center"
                    x-data x-on:click="const c = document.documentElement.classList.toggle('sb-ciut'); localStorage.setItem('panada-sb', c ? 'ciut' : 'lebar')"
                    title="Ciutkan / lebarkan menu" aria-label="Ciutkan atau lebarkan menu samping">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="ciut:rotate-180" aria-hidden="true"><path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"/></svg>
            </button>
        </div>
    </div>
</aside>
