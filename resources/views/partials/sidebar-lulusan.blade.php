{{-- Menu samping kiri lulusan (layar ≥ 1024 px). Bisa diciutkan; pilihan diingat di perangkat. --}}
@php
    $l = auth('lulusan')->user()->loadMissing('prodi');
    $inisial = collect(preg_split('/\s+/', trim($l->nama)))->take(2)->map(fn ($k) => mb_substr($k, 0, 1))->implode('');
@endphp
<aside class="hidden lg:flex flex-col shrink-0 w-[264px] ciut:w-[76px] sticky top-[61px] h-[calc(100vh-61px)] bg-card border-r border-line transition-[width] duration-200" aria-label="Menu lulusan">
    <div class="p-3 border-b border-line flex items-center gap-3 ciut:justify-center">
        <span class="w-11 h-11 shrink-0 rounded-full bg-teal text-white font-bold flex items-center justify-center text-[15px]" aria-hidden="true">{{ mb_strtoupper($inisial) }}</span>
        <div class="min-w-0 ciut:sr-only">
            <p class="font-semibold text-[15px] leading-tight truncate" title="{{ $l->nama }}">{{ $l->nama }}</p>
            <p class="text-[12px] text-muted leading-tight truncate">{{ $l->nim }} · {{ $l->prodi?->nama_singkat }}</p>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto p-3" aria-label="Navigasi lulusan">
        @include('partials.menu-lulusan', ['gaya' => 'samping'])
    </nav>

    <div class="border-t border-line p-3 flex gap-2 ciut:flex-col">
        <form method="POST" action="{{ route('lulusan.keluar') }}" class="flex-1">@csrf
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
</aside>
@once
@push('skrip')
<script>
    // Sorot menu bagian halaman draft yang sedang terlihat (lembar, tracer, buku, riwayat).
    (() => {
        const tautan = [...document.querySelectorAll('a.menu-lulusan[data-bagian]')];
        const bagian = tautan.map((a) => document.getElementById(a.dataset.bagian)).filter(Boolean);
        if (!bagian.length || !('IntersectionObserver' in window)) return;
        const io = new IntersectionObserver((isi) => {
            isi.filter((e) => e.isIntersecting).forEach((e) => {
                tautan.forEach((a) => a.dataset.bagian === e.target.id ? a.setAttribute('aria-current', 'location') : a.getAttribute('aria-current') === 'location' && a.removeAttribute('aria-current'));
            });
        }, { rootMargin: '-30% 0px -60% 0px' });
        bagian.forEach((b) => io.observe(b));
    })();
</script>
@endpush
@endonce
