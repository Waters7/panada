{{-- Pengingat lulusan belum ada PIN per gelombang (terlama dulu). $pengingat dari KomponenPetugas::pengingatPin(); $bisaIsi: tampilkan tautan Isi PIN; $aktif: id gelombang yang sedang dibuka (opsional). --}}
@if ($pengingat->isNotEmpty())
    @php $lama = $pengingat->where('lama', true); @endphp
    <section id="pengingat-pin" data-panduan="pin-pengingat" @class(['rounded-2xl p-4 sm:p-5 space-y-3 border', 'bg-warn-bg text-warn-ink border-warn-line' => $lama->isNotEmpty(), 'card' => $lama->isEmpty()]) role="status" aria-labelledby="judulPengingatPin">
        <div>
            <h2 id="judulPengingatPin" class="font-head font-bold text-[18px]">Pengingat: {{ $pengingat->sum('n') }} lulusan belum ada PIN</h2>
            <p class="text-[15px] mt-0.5">
                @if ($lama->isNotEmpty())
                    <b>{{ $lama->sum('n') }} di antaranya dari periode sebelumnya</b> ({{ $lama->count() }} gelombang). Ijazah mereka belum bisa dicetak; lengkapi lebih dulu.
                @else
                    Ijazah belum bisa dicetak sebelum PIN diisi.
                @endif
            </p>
        </div>
        <ul class="grid sm:grid-cols-2 gap-2">
            @foreach ($pengingat as $g)
                <li wire:key="pp{{ $g['gelombang']->id }}" @class(['rounded-xl bg-card text-ink border p-3 space-y-1', 'border-warn-line' => $g['lama'], 'border-line' => ! $g['lama'], 'ring-2 ring-teal' => ($aktif ?? null) === $g['gelombang']->id])>
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold flex-1 min-w-[140px]">{{ $g['gelombang']->label() }}</p>
                        @if ($g['lama']) <span class="pill bg-warn-bg text-warn-ink">Periode sebelumnya</span> @endif
                        <span class="font-serif font-bold text-[20px]">{{ $g['n'] }}</span>
                    </div>
                    <p class="text-[13px] text-muted">{{ $g['prodi']->map(fn ($p) => $p['nama'].' '.$p['n'])->join(' · ') }}</p>
                    @if (! empty($bisaIsi) && ($aktif ?? null) !== $g['gelombang']->id)
                        <a href="{{ route('admin.isi-pin', ['gel' => $g['gelombang']->id]) }}" wire:navigate class="inline-flex items-center min-h-[44px] underline font-semibold text-[15px]">Isi PIN gelombang ini →</a>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif
