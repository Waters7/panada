<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 space-y-5">
    @php
        $jam = (int) now()->format('G');
    @endphp
    <div class="card overflow-hidden flex flex-wrap items-center gap-4 p-4 sm:p-5">
        <div class="flex-[1_1_260px]">
            <p class="font-serif font-bold text-[22px] sm:text-[26px] leading-tight">Selamat {{ $jam < 11 ? 'pagi' : ($jam < 15 ? 'siang' : ($jam < 19 ? 'sore' : 'malam')) }}, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(',')->words(2, '') }}</p>
            <p class="text-body text-[15px] mt-1">{{ now()->translatedFormat('l, j F Y') }} · tekan <kbd class="text-[12px] border border-line rounded-md px-1.5">Ctrl K</kbd> untuk mencari lulusan atau menu.</p>
        </div>
        <span class="bg-white rounded-xl px-3 py-2 shrink-0"><img src="{{ asset('img/slogan-bbb.png') }}" alt="Bergerak, Inovatif, Berdampak – Menuju Keunggulan Asia Pasifik 2039" class="h-14 sm:h-16 w-auto"></span>
    </div>
    <div class="flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[220px]">
            <p class="text-[14px] text-muted">{{ auth()->user()->namaPeran() }}{{ auth()->user()->jurusan ? ' · Jurusan '.auth()->user()->jurusan->nama : '' }}</p>
            <h1 class="h2">Dasbor monitoring ijazah</h1>
        </div>
        <div>
            <label for="fTahun" class="lbl text-[13px]">Tahun lulus</label>
            <select id="fTahun" wire:model.live="tahun" class="field min-h-[44px] w-auto pr-8">
                @foreach ($semuaTahun as $t) <option value="{{ $t }}">{{ $t }}</option> @endforeach
            </select>
        </div>
        <div>
            <label for="fGel" class="lbl text-[13px]">Gelombang</label>
            <select id="fGel" wire:model.live="gelombang" class="field min-h-[44px] w-auto pr-8">
                <option value="">Semua</option>
                @foreach ($semuaGelombang as $g) <option value="{{ $g->id }}">{{ $g->nama }}</option> @endforeach
            </select>
        </div>
        <div>
            <label for="fJur" class="lbl text-[13px]">Jurusan</label>
            <select id="fJur" wire:model.live="jurusan" class="field min-h-[44px] w-auto pr-8" @disabled($terkunci)>
                @unless ($terkunci) <option value="">Semua</option> @endunless
                @foreach ($semuaJurusan as $j) <option value="{{ $j->id }}">{{ $j->nama }}</option> @endforeach
            </select>
        </div>
        <div>
            <label for="fProdi" class="lbl text-[13px]">Program studi</label>
            <select id="fProdi" wire:model.live="prodi" class="field min-h-[44px] w-auto pr-8">
                <option value="">Semua</option>
                @foreach ($semuaProdi as $p) <option value="{{ $p->id }}">{{ $p->nama_singkat }}</option> @endforeach
            </select>
        </div>
        <button type="button" wire:click="ekspor" wire:loading.attr="disabled" wire:target="ekspor" class="btn-outline min-h-[44px]">
            <span wire:loading.remove wire:target="ekspor">Ekspor Excel</span><span wire:loading wire:target="ekspor">Menyiapkan…</span>
        </button>
    </div>

    @include('partials.pengingat-pin', ['pengingat' => $pengingat, 'bisaIsi' => $bisaIsiPin])

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-8 gap-3">
        @foreach ($kartu as $k)
            @if ($k['kunci'] === 'bermasalah')
                <a href="#perhatian" data-kartu="bermasalah" class="rounded-2xl p-4 block bg-warn-bg text-warn-ink border border-warn-line hover:border-warn-ink">
                    <div class="font-serif font-bold text-[34px] leading-none">{{ $k['n'] }}</div>
                    <div class="mt-1 text-[14px]">{{ $k['label'] }}</div>
                </a>
            @else
                <div data-kartu="{{ $k['kunci'] }}" @class(['rounded-2xl p-4', 'bg-navy text-white' => $k['gaya'] === 'navy', 'card' => ! $k['gaya']])>
                    <div class="font-serif font-bold text-[34px] leading-none">{{ $k['n'] }}</div>
                    <div class="mt-1 text-[14px] {{ $k['gaya'] ? '' : 'text-muted' }}">{{ $k['label'] }}</div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="grid lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] gap-5">
        <section class="card p-5">
            <h2 class="font-head font-bold text-[18px] mb-3">Sebaran tahap</h2>
            <div class="space-y-2">
                @foreach ($sebaran as [$t, $n])
                    <div class="grid grid-cols-[minmax(0,170px)_1fr_40px] items-center gap-3 text-[14px]">
                        <span class="truncate">{{ $t->label() }}</span>
                        <div class="h-3 rounded-full bg-cream overflow-hidden"><div class="h-full bg-teal-bright" style="width: {{ $total ? round($n / $total * 100) : 0 }}%"></div></div>
                        <span class="text-right font-semibold">{{ $n }}</span>
                    </div>
                @endforeach
            </div>
            @php $belumBuka = $sebaran[0][1]; @endphp
            @if ($belumBuka)
                <p class="text-[14px] text-muted mt-3">{{ $belumBuka }} lulusan belum membuka draft.</p>
            @endif

            <h3 class="font-head font-bold text-[16px] mt-5 mb-2">Tren 8 minggu terakhir</h3>
            @php $maks = max(1, $tren->max('cetak'), $tren->max('terima')); @endphp
            <div class="grid grid-cols-8 gap-2 items-end h-28" role="img" aria-label="Ijazah tercetak dan diterima per minggu">
                @foreach ($tren as $m)
                    <div class="flex flex-col items-center gap-1 h-full justify-end" title="Minggu {{ $m['minggu']->format('d/m') }}: {{ $m['cetak'] }} tercetak, {{ $m['terima'] }} diterima">
                        <div class="flex items-end gap-0.5 h-full w-full justify-center">
                            <div class="w-2.5 rounded-t bg-teal" style="height: {{ round($m['cetak'] / $maks * 100) }}%"></div>
                            <div class="w-2.5 rounded-t bg-lime" style="height: {{ round($m['terima'] / $maks * 100) }}%"></div>
                        </div>
                        <span class="text-[11px] text-muted">{{ $m['minggu']->format('d/m') }}</span>
                    </div>
                @endforeach
            </div>
            <p class="text-[13px] text-muted mt-2"><span class="inline-block w-2.5 h-2.5 rounded-sm bg-teal align-middle"></span> tercetak · <span class="inline-block w-2.5 h-2.5 rounded-sm bg-lime align-middle"></span> diterima ({{ $tren->sum('cetak') }} / {{ $tren->sum('terima') }})</p>
        </section>

        <section class="card p-5 space-y-3" id="perhatian">
            <h2 class="font-head font-bold text-[18px]">Daftar perhatian</h2>
            <h3 class="font-head font-bold text-[15px] text-muted">Ijazah bermasalah (terlama)</h3>
            @forelse ($masalah as $m)
                <a href="{{ route('admin.lulusan', $m->lulusan_id) }}" class="block rounded-xl border border-warn-line bg-warn-bg text-warn-ink p-3">
                    <p class="font-semibold">{{ $m->lulusan->nama }} · {{ $m->lulusan->nim }}</p>
                    <p class="text-[14px]">{{ $m->kategori }}: {{ $m->catatan }}</p>
                    <p class="text-[13px] opacity-80">Dibuka {{ $m->created_at->diffForHumans() }}</p>
                </a>
            @empty
                <p class="text-muted">Tidak ada masalah terbuka.</p>
            @endforelse

            <h3 class="font-head font-bold text-[15px] text-muted pt-2">Belum membuka draft, lewat batas verifikasi · {{ $belumBukaLewatBatas->count() }}</h3>
            @forelse ($belumBukaLewatBatas->take(6) as $x)
                <a href="{{ route('admin.lulusan', $x) }}" class="block rounded-xl border border-line p-3 hover:border-teal">
                    <p class="font-semibold">{{ $x->nama }} · {{ $x->nim }}</p>
                    <p class="text-[13px] text-muted">{{ $x->prodi->nama_singkat }} · batas {{ \App\Support\Tanggal::indo($x->gelombang->batas_verifikasi) }}</p>
                </a>
            @empty
                <p class="text-muted text-[14px]">Tidak ada.</p>
            @endforelse

            <h3 class="font-head font-bold text-[15px] text-muted pt-2">Tercetak, belum diambil &gt; {{ config('panada.dasbor.belum_diambil_hari') }} hari · {{ $belumDiambil->count() }}</h3>
            @forelse ($belumDiambil->take(6) as $x)
                <a href="{{ route('admin.lulusan', $x) }}" class="block rounded-xl border border-line p-3 hover:border-teal">
                    <p class="font-semibold">{{ $x->nama }} · {{ $x->nim }}</p>
                    <p class="text-[13px] text-muted">{{ $x->prodi->nama_singkat }} · {{ $x->tahap->label() }} · cetak {{ \App\Support\Tanggal::indo(\Illuminate\Support\Carbon::parse($x->terakhir_cetak)) }}</p>
                </a>
            @empty
                <p class="text-muted text-[14px]">Tidak ada.</p>
            @endforelse
        </section>
    </div>

    <section class="card p-5">
        <h2 class="font-head font-bold text-[18px] mb-3">Rekap per program studi</h2>
        <div class="overflow-x-auto">
            <table class="tbl min-w-[840px]">
                <thead><tr><th>Program studi</th><th class="text-right">Lulusan</th><th>Verifikasi draft</th><th>Disetujui</th><th>PIN</th><th>Tercetak</th><th>Diterima</th><th class="text-right">Bermasalah</th><th class="text-right">Rata-rata hari</th></tr></thead>
                <tbody>
                @forelse ($rekapProdi as $r)
                    <tr>
                        <td><a class="font-semibold underline" href="{{ route('admin.status', ['prodi' => $r['p']->id]) }}">{{ $r['p']->nama_singkat }}</a><div class="text-[13px] text-muted">{{ $r['p']->jurusan->nama }}</div></td>
                        <td class="text-right font-semibold">{{ $r['n'] }}</td>
                        @foreach (['kirim', 'setuju', 'pin', 'cetak', 'terima'] as $k)
                            <td>
                                <div class="text-[13px]">{{ $r[$k] }} / {{ $r['n'] }}</div>
                                <div class="h-2 rounded-full bg-cream overflow-hidden w-24"><div class="h-full bg-teal" style="width: {{ round($r[$k] / max($r['n'], 1) * 100) }}%"></div></div>
                            </td>
                        @endforeach
                        <td class="text-right {{ $r['masalah'] ? 'text-warn-ink font-bold' : '' }}">{{ $r['masalah'] }}</td>
                        <td class="text-right" title="Rata-rata hari dari tanggal lulus sampai ijazah diterima">{{ $r['rata_hari'] ?? '–' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-muted">Belum ada lulusan untuk filter ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
