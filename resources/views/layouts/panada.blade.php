@props(['title' => null, 'petugas' => false])
@php
    $staf = auth('web')->user();
    $lulusan = auth('lulusan')->user();
    $menuSurvei = ! $lulusan && \App\Models\SurveiMitra::dibuka();   // untuk instansi mitra, selama survei dibuka
    // Menu samping kiri untuk petugas di halaman kerja petugas (dan buku alumni).
    $samping = $staf && ($petugas || request()->routeIs('buku.*'));
    // Menu samping lulusan di halaman lulusan, buku alumni, dan cek status miliknya.
    $sampingLulusan = ! $staf && $lulusan && (request()->routeIs('lulusan.*', 'buku.*', 'bantuan') || (request()->routeIs('cek-status') && request('nim') === $lulusan->nim));
@endphp
<!DOCTYPE html>
<html lang="id" class="motion-safe:scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}PANADA – Portal Alumni dan Data Akademik</title>
    <link rel="icon" href="{{ asset('img/panada-ikon.svg') }}" type="image/svg+xml">
    <meta name="theme-color" content="#0D3F6E">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <script>if ('serviceWorker' in navigator) addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));</script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tema')
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col">
<a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 btn-lime btn-sm">Lompat ke isi</a>

<header class="sticky top-0 z-30 bg-card border-b border-line" x-data="{ buka: false }">
    <div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-2.5 flex items-center gap-3 sm:gap-5">
        <a href="{{ route('beranda') }}" class="flex items-center gap-3 shrink-0" aria-label="PANADA beranda">
            <span class="bg-white rounded-lg px-1.5 py-1 hidden sm:inline-flex items-center gap-1.5"><img src="{{ asset('img/kemenkes-poltekkes.png') }}" alt="Kemenkes Poltekkes Manado" class="h-8 w-auto"><span class="w-px h-6 bg-line" aria-hidden="true"></span><img src="{{ asset('img/logo-bib.png') }}" alt="Bergerak, Inovatif, Berdampak" title="Bergerak, Inovatif, Berdampak" class="h-8 w-auto"></span>
            <img src="{{ asset('img/panada.svg') }}" alt="PANADA" class="logo-light h-10 w-auto">
            <img src="{{ asset('img/panada-putih.svg') }}" alt="PANADA" class="logo-dark h-10 w-auto">
        </a>

        <nav class="hidden lg:flex ml-auto items-center gap-1 font-head font-semibold text-[15px]" aria-label="Menu utama">
            <a href="{{ route('beranda') }}" class="px-3 py-2.5 rounded-lg hover:bg-cream">Beranda</a>
            <a href="{{ route('cek-status') }}" class="px-3 py-2.5 rounded-lg hover:bg-cream">Cek Status</a>
            <a href="{{ route('bantuan') }}" class="px-3 py-2.5 rounded-lg hover:bg-cream">Bantuan</a>
            @if ($menuSurvei)<a href="{{ route('survei-mitra') }}" class="px-3 py-2.5 rounded-lg hover:bg-cream">Survei Mitra</a>@endif
            @if ($staf)
                <a href="{{ route('admin.dasbor') }}" class="px-3 py-2.5 rounded-lg hover:bg-cream">Ruang Petugas</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-outline btn-sm ml-2">Keluar</button></form>
            @elseif ($lulusan)
                <a href="{{ route('lulusan.draft') }}" class="px-3 py-2.5 rounded-lg hover:bg-cream">Draft Ijazah</a>
                <a href="{{ route('buku.rak') }}" class="px-3 py-2.5 rounded-lg hover:bg-cream">Buku Alumni</a>
                <form method="POST" action="{{ route('lulusan.keluar') }}">@csrf<button class="btn-outline btn-sm ml-2">Keluar</button></form>
            @else
                <a href="{{ route('lulusan.masuk') }}" class="btn-primary ml-2">Masuk</a>
            @endif
            <button type="button" class="ml-1 w-11 h-11 rounded-xl border border-line flex items-center justify-center" aria-label="Ganti tema terang/gelap"
                x-on:click="gantiTema()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            </button>
        </nav>

        <button type="button" class="lg:hidden ml-auto w-11 h-11 rounded-xl border border-line flex items-center justify-center" aria-label="Buka menu" aria-controls="menu-hp" :aria-expanded="buka" x-on:click="buka = !buka">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </div>

    <div id="menu-hp" class="lg:hidden border-t border-line px-4 pb-4 pt-2 font-head font-semibold" x-show="buka" x-cloak x-transition>
        <a href="{{ route('beranda') }}" class="block py-3 border-b border-line">Beranda</a>
        <a href="{{ route('cek-status') }}" class="block py-3 border-b border-line">Cek Status Ijazah</a>
        <a href="{{ route('bantuan') }}" class="block py-3 border-b border-line">Bantuan</a>
        @if ($menuSurvei)<a href="{{ route('survei-mitra') }}" class="block py-3 border-b border-line">Survei Mitra <span lang="en" class="font-normal text-muted">/ Partner Survey</span></a>@endif
        @if ($staf)
            <p class="pt-3 pb-1 text-[13px] text-muted">Petugas · {{ $staf->name }}</p>
            <button type="button" x-on:click="buka = false; $dispatch('buka-cari')" class="w-full min-h-[48px] flex items-center gap-2 px-3 my-1 rounded-xl border border-line bg-field text-muted font-sans font-normal">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>Cari menu atau lulusan…
            </button>
            @if ($samping && \App\Support\PanduanPetugas::untuk($staf))
                <button type="button" x-on:click="buka = false; $dispatch('buka-panduan')" class="w-full min-h-[48px] flex items-center gap-2 px-3 my-1 rounded-xl border border-line">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="{{ \App\Support\MenuPetugas::IKON['bantuan'] }}"/></svg>Tuntun saya
                </button>
            @endif
            @include('partials.menu-petugas', ['gaya' => 'daftar'])
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full text-left py-3">Keluar</button></form>
        @elseif ($lulusan)
            <p class="pt-3 pb-1 text-[13px] text-muted">Lulusan · {{ $lulusan->nama }} ({{ $lulusan->nim }})</p>
            <div x-on:click="if ($event.target.closest('a')) buka = false">@include('partials.menu-lulusan', ['gaya' => 'daftar'])</div>
            <form method="POST" action="{{ route('lulusan.keluar') }}" class="border-t border-line mt-3">@csrf<button class="block w-full text-left py-3">Keluar</button></form>
        @else
            <a href="{{ route('lulusan.masuk') }}" class="block py-3 border-b border-line font-semibold">Masuk</a>
        @endif
        <button type="button" class="block w-full text-left py-3" x-on:click="gantiTema()">Ganti tema terang/gelap</button>
    </div>
</header>

<div class="flex-1 flex">
@if ($samping)
    @include('partials.sidebar-petugas')
    @include('partials.palet-cari')
    @include('partials.panduan-petugas')
@elseif ($sampingLulusan)
    @include('partials.sidebar-lulusan')
@endif
<main id="isi" class="flex-1 min-w-0">

    @if (session('pesan'))
        <div class="max-w-[1240px] mx-auto px-4 sm:px-6 pt-5"><p class="ok" role="status">{{ session('pesan') }}</p></div>
    @endif
    @if (session('galat'))
        <div class="max-w-[1240px] mx-auto px-4 sm:px-6 pt-5"><p class="err" role="alert">{{ session('galat') }}</p></div>
    @endif

    {{ $slot }}
</main>
</div>

<div class="bg-white border-t border-line">
    <div class="max-w-[1240px] mx-auto px-4 py-4 flex justify-center">
        <img src="{{ asset('img/slogan-bbb.png') }}" alt="Bergerak, Inovatif, Berdampak – Menuju Keunggulan Asia Pasifik 2039" class="h-16 sm:h-24 w-auto">
    </div>
</div>
<footer class="bg-navy text-white/85">
    <div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-8 flex flex-wrap items-center gap-6">
        <img src="{{ asset('img/panada-putih.svg') }}" alt="PANADA" class="h-14 w-auto">
        <p class="flex-[1_1_260px] text-[15px]">Bagian Akademik · Politeknik Kesehatan Kemenkes Manado<br><span class="text-white/70">Luar renyah, dalamnya lengkap.</span></p>
        <div class="flex items-center gap-3 text-[14px]"><img src="{{ asset('img/blu-speed.png') }}" alt="BLU Speed" class="w-12 h-12">Layanan BLU</div>
    </div>
</footer>
@stack('skrip')
@livewireScripts
</body>
</html>
