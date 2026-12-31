{{--
  Menu lulusan: progres ijazah + pintasan ke bagian halaman draft, status, tracer, buku alumni.
  $gaya: 'samping' (sidebar desktop) atau 'daftar' (laci menu HP).
--}}
@php
    $l = auth('lulusan')->user();
    $T = \App\Enums\TahapIjazah::class;
    $terkirim = $l->tahap->minimal($T::DikirimLulusan);
    $diDraft = request()->routeIs('lulusan.draft');
    $ke = fn (string $bagian) => $diDraft ? '#'.$bagian : route('lulusan.draft').'#'.$bagian;
    $sudahTracer = $terkirim && ($l->tracerTerakhir() || $l->tracerManual);
    $I = \App\Support\MenuPetugas::IKON;
    $I['draft'] = 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M9 13h6M9 17h4';
    $I['cetak'] = 'M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z';
    $I['riwayat'] = 'M12 8v4l3 3M3.05 11a9 9 0 1 1 .5 4M3 4v5h5';
    $I['cari'] = 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-4.3-4.3';

    $grup = [
        'Ijazah' => array_filter([
            ['url' => route('lulusan.draft'), 'label' => $terkirim ? 'Ringkasan ijazah' : 'Draft ijazah', 'ikon' => 'draft', 'aktif' => $diDraft, 'tanda' => $terkirim ? null : 'Periksa'],
            $terkirim ? ['url' => $ke('lembar'), 'label' => 'Lembar verifikasi', 'ikon' => 'cetak', 'bagian' => 'lembar',
                'tanda' => $l->verifikasiTerakhir?->lembar_diterima_at ? null : ($l->tahap === $T::DikirimLulusan ? 'Cetak' : null)] : null,
            ['url' => route('cek-status', ['nim' => $l->nim]), 'label' => 'Status ijazah', 'ikon' => 'cari', 'aktif' => request()->routeIs('cek-status')],
            $l->tahap === $T::Diterima && $l->tandaTerima ? ['url' => route('lulusan.tanda-terima'), 'label' => 'Tanda terima (PDF)', 'ikon' => 'terima', 'baru' => true] : null,
            $l->tahap === $T::SiapDiambil ? ['url' => route('lulusan.isi-tanda-terima'), 'label' => 'Isi tanda terima', 'ikon' => 'terima', 'aktif' => request()->routeIs('lulusan.isi-tanda-terima'), 'tanda' => 'Isi'] : null,
            $terkirim ? ['url' => $ke('riwayat'), 'label' => 'Riwayat proses', 'ikon' => 'riwayat', 'bagian' => 'riwayat'] : null,
        ]),
        'Alumni' => array_filter([
            $terkirim ? ['url' => $ke('tracer'), 'label' => 'Tracer study', 'ikon' => 'tracer', 'bagian' => 'tracer', 'tanda' => $sudahTracer ? null : 'Isi'] : null,
            ['url' => route('buku.rak'), 'label' => 'Buku alumni', 'ikon' => 'buku', 'aktif' => request()->routeIs('buku.*')],
            $terkirim ? ['url' => $ke('buku'), 'label' => 'Privasi buku alumni', 'ikon' => 'akun', 'bagian' => 'buku'] : null,
        ]),
        'Lainnya' => [
            ['url' => route('bantuan'), 'label' => 'Bantuan', 'ikon' => 'bantuan', 'aktif' => request()->routeIs('bantuan')],
        ],
    ];

    // Progres ijazah (6 langkah ringkas).
    $langkah = [
        ['Periksa draft & kirim', $T::DikirimLulusan],
        ['Disetujui jurusan', $T::DisetujuiJurusan],
        ['Dicetak', $T::Tercetak],
        ['Tanda tangan', $T::ProsesTtdDirektur],
        ['Siap diambil', $T::SiapDiambil],
        ['Diterima', $T::Diterima],
    ];
@endphp

@if (($gaya ?? 'samping') === 'samping')
    <div class="px-3 pb-3 mb-3 border-b border-line ciut:hidden">
        <p class="text-[12px] font-bold uppercase tracking-wider text-muted mb-2">Progres ijazah</p>
        <ol class="space-y-0">
            @foreach ($langkah as $i => [$teks, $tahap])
                @php
                    $selesai = $l->tahap->minimal($tahap);
                    $sekarang = ! $selesai && ($i === 0 || $l->tahap->minimal($langkah[$i - 1][1]));
                @endphp
                <li class="flex gap-2.5 items-start relative pb-2.5 last:pb-0">
                    @unless ($loop->last)<span class="absolute left-[9px] top-5 bottom-0 w-0.5 {{ $selesai ? 'bg-teal' : 'bg-line' }}" aria-hidden="true"></span>@endunless
                    <span class="relative z-10 w-5 h-5 shrink-0 rounded-full flex items-center justify-center text-[11px] font-bold
                        {{ $selesai ? 'bg-teal text-white' : ($sekarang ? 'bg-lime text-navy ring-4 ring-lime/30' : 'bg-cream border border-line text-muted') }}" aria-hidden="true">{{ $selesai ? '✓' : $i + 1 }}</span>
                    <span class="text-[14px] leading-5 {{ $selesai ? 'text-body' : ($sekarang ? 'font-bold text-ink' : 'text-muted') }}">
                        {{ $teks }}<span class="sr-only">{{ $selesai ? ' (selesai)' : ($sekarang ? ' (sekarang)' : '') }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
    </div>
@endif

@foreach ($grup as $judul => $isi)
    <div class="{{ ($gaya ?? 'samping') === 'samping' ? 'mt-4 first:mt-0' : 'mt-3' }}">
        <p class="px-3 pb-1 text-[12px] font-bold uppercase tracking-wider text-muted ciut:sr-only">{{ $judul }}</p>
        <ul class="space-y-0.5">
            @foreach ($isi as $m)
                <li>
                    <a href="{{ $m['url'] }}" title="{{ $m['label'] }}" @if ($m['aktif'] ?? false) aria-current="page" @endif
                       @isset($m['bagian']) data-bagian="{{ $m['bagian'] }}" @endisset @if ($m['baru'] ?? false) target="_blank" @endif
                       class="menu-lulusan relative flex items-center gap-3 min-h-[44px] px-3 rounded-xl font-head font-semibold text-[15px] ciut:justify-center ciut:px-0
                              {{ ($m['aktif'] ?? false) ? 'bg-teal text-white' : 'text-body hover:bg-cream hover:text-ink' }}
                              aria-[current=location]:bg-teal-soft aria-[current=location]:text-teal-ink">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true"><path d="{{ $I[$m['ikon']] }}"/></svg>
                        <span class="flex-1 truncate ciut:sr-only">{{ $m['label'] }}</span>
                        @if ($m['tanda'] ?? null)
                            <span class="h-6 px-2 rounded-full text-[12px] font-bold flex items-center bg-lime text-navy ciut:absolute ciut:top-1 ciut:right-1.5 ciut:w-2.5 ciut:h-2.5 ciut:p-0 ciut:text-[0px]">{{ $m['tanda'] }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endforeach
