@php use App\Models\SurveiMitra as S;
    $t = fn (string $k, string $b) => __('survei.'.$k, [], $b);
    $teks = $bahasa === '' ? ['en', 'ja', 'id'] : [$bahasa]; @endphp
{{-- Poster A4 QR survei mitra. Halaman berdiri sendiri supaya hasil cetak tidak membawa menu aplikasi. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR Survei Mitra · PANADA</title>
    <link rel="icon" href="{{ asset('img/panada-ikon.svg') }}" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>@page { size: A4 portrait; margin: 12mm; }</style>
</head>
<body class="bg-white text-navy" x-data>
    <div class="print:hidden border-b border-navy/20 p-4 sm:px-6 space-y-3">
        <p><a href="{{ route('admin.survei') }}" class="underline inline-flex items-center min-h-[44px]">← Survei mitra</a></p>
        <h1 class="font-head font-extrabold text-[22px]">QR survei mitra</h1>
        @unless ($dibuka)<p class="font-semibold">Survei masih ditutup. Buka survei dulu sebelum QR dibagikan.</p>@endunless
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:w-64"><label for="qrBahasa" class="block font-head font-semibold text-[15px] mb-1">Bahasa poster dan formulir</label>
                <select id="qrBahasa" name="bahasa" class="w-full min-h-[48px] rounded-xl border border-navy/40 bg-white text-navy px-3 text-[16px]" x-on:change="$el.form.submit()">
                    <option value="">Tiga bahasa (formulir Inggris)</option>
                    @foreach (S::BAHASA as $k => [, $nama])<option value="{{ $k }}" @selected($bahasa === $k)>{{ $nama }}</option>@endforeach
                </select></div>
            <button type="button" class="btn-primary" x-on:click="window.print()">Cetak poster</button>
            <button type="button" class="inline-flex items-center justify-center min-h-[48px] px-5 rounded-xl border-2 border-navy font-head font-bold" x-on:click="unduhQr()">Unduh QR (PNG)</button>
        </form>
    </div>

    <main class="max-w-[720px] mx-auto px-5 py-8 print:py-0 text-center space-y-6">
        <img src="{{ asset('img/kemenkes-poltekkes.png') }}" alt="Kemenkes Poltekkes Manado" class="h-16 w-auto mx-auto">
        <div class="space-y-3">
            @foreach ($teks as $b)
                <p lang="{{ $b }}" @class(['font-head font-extrabold leading-tight', 'text-[30px]' => $loop->first, 'text-[19px]' => ! $loop->first])>{{ $t('judul', $b) }}</p>
            @endforeach
            <p class="font-head font-extrabold text-[24px]">{{ $tahun }}</p>
        </div>
        <img id="qr" src="{{ \App\Support\Qr::dataUri($tautan, 600) }}" alt="QR menuju {{ $tautan }}" class="w-[82mm] max-w-full aspect-square mx-auto">
        <div class="space-y-1 text-[18px]">
            @foreach ($teks as $b)<p lang="{{ $b }}" class="font-semibold">{{ $t('pindai', $b) }}</p>@endforeach
        </div>
        <p class="text-[16px] font-semibold text-teal break-all">{{ $tautan }}</p>
        <p class="text-[15px]">Poltekkes Kemenkes Manado</p>
    </main>
    <script>
        // PNG 1200 px dengan tepi putih agar tetap terbaca saat ditempel di undangan atau WhatsApp.
        function unduhQr() {
            const k = document.createElement('canvas'), c = k.getContext('2d');
            k.width = k.height = 1200;
            c.fillStyle = 'white';
            c.fillRect(0, 0, 1200, 1200);
            c.drawImage(document.getElementById('qr'), 90, 90, 1020, 1020);
            const a = document.createElement('a');
            a.href = k.toDataURL('image/png');
            a.download = 'qr-survei-mitra-{{ $tahun }}{{ $bahasa !== '' ? '-'.$bahasa : '' }}.png';
            a.click();
        }
    </script>
    @livewireScripts
</body>
</html>
