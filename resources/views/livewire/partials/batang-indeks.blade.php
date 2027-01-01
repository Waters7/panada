{{-- Batang mendatar Indeks Kepuasan 0–100%. $baris: label, n, ik, keseluruhan (SurveiMitra::rekap); $kunci: awalan wire:key. --}}
@php use App\Models\SurveiMitra as S; @endphp
<ul class="space-y-3">
    @foreach ($baris as $r)
        <li wire:key="bi{{ $kunci }}{{ $r['label'] }}" class="grid grid-cols-[1fr_60px] lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_60px] gap-x-4 gap-y-1 items-center text-[15px]">
            <span class="max-lg:col-span-2 break-words">{{ $r['label'] }} <span class="text-[14px] text-muted">({{ $r['n'] }} jawaban)</span></span>
            <div class="h-5 rounded-r-[4px] bg-cream" title="{{ $r['label'] }}: indeks {{ S::persen($r['ik']['indeks']) }}, keseluruhan {{ S::persen($r['keseluruhan']['indeks']) }}, {{ $r['n'] }} jawaban">
                <div class="h-full rounded-r-[4px] hover:brightness-110" style="width: {{ round($r['ik']['indeks'] ?? 0, 1) }}%; background: var(--skala-5)"></div>
            </div>
            <b class="text-right whitespace-nowrap">{{ S::persen($r['ik']['indeks']) }}</b>
        </li>
    @endforeach
</ul>
