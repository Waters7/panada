@php use App\Livewire\Admin\ChecklistGelombang; use App\Support\Tanggal; $langkah = ChecklistGelombang::LANGKAH; @endphp
<div class="max-w-[1320px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Checklist gelombang</h1>
        <p class="text-body mt-1 max-w-[820px]">Kemajuan ijazah setiap gelombang, per program studi dan per lulusan.</p>
    </div>

    @if (! $gelombang)
        <p class="card p-5 text-muted">Belum ada lulusan.</p>
    @else
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3" role="group" aria-label="Pilih gelombang">
        @foreach ($semuaGelombang as $g)
            @php $r = $per[$g->id]; @endphp
            <button type="button" wire:key="g{{ $g->id }}" wire:click="pilihGelombang({{ $g->id }})" aria-pressed="{{ $g->id === $gelombang->id ? 'true' : 'false' }}"
                @class(['card p-4 text-left', 'ring-2 ring-teal' => $g->id === $gelombang->id])>
                <span class="block font-head font-bold">{{ $g->nama }}</span>
                <span class="block text-[14px] text-muted">Yudisium {{ Tanggal::indo($g->tanggal_lulus) }}</span>
                <span class="block text-[15px] mt-1"><b>{{ $r->selesai }}</b> dari {{ $r->n }} sudah diterima</span>
            </button>
        @endforeach
    </div>

    <section class="card p-4 sm:p-5 space-y-3" aria-labelledby="ckRekap">
        <h2 id="ckRekap" class="font-head font-extrabold text-[18px]">{{ $gelombang->nama }}: rekap per program studi</h2>
        <div class="relative overflow-x-auto">
            <table class="tbl min-w-[980px]">
                <thead><tr><th>Program studi</th><th>Lulusan</th>@foreach ($langkah as $label)<th>{{ $label }}</th>@endforeach<th>Bermasalah</th></tr></thead>
                <tbody>
                    @foreach ($rekap as $r)
                        <tr wire:key="r{{ $gelombang->id }}-{{ $r['p']->id }}">
                            <td><button type="button" wire:click="pilihProdi('{{ $r['p']->id }}')" aria-pressed="{{ $prodi === (string) $r['p']->id ? 'true' : 'false' }}" @class(['text-left underline min-h-[44px]', 'font-bold' => $prodi === (string) $r['p']->id])>{{ $r['p']->nama_singkat }}</button></td>
                            <td>{{ $r['n'] }}</td>
                            @foreach ($langkah as $k => $label)
                                <td class="whitespace-nowrap">@if ($r['ok'][$k] === $r['n'])<span class="pill bg-teal-soft text-teal-ink">✓ {{ $r['n'] }}</span>@else<span class="pill bg-warn-bg text-warn-ink">{{ $r['ok'][$k] }} / {{ $r['n'] }}</span>@endif</td>
                            @endforeach
                            <td>{{ $r['masalah'] ?: '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-[15px]"><b>Total {{ $total['n'] }}:</b> @foreach ($langkah as $k => $label){{ $label }} {{ $total['ok'][$k] }}{{ $loop->last ? '' : ' · ' }}@endforeach</p>
    </section>

    <section class="card p-5 grid sm:grid-cols-3 gap-3">
        <div><label for="ckProdi" class="lbl">Program studi</label>
            <select id="ckProdi" wire:model.live="prodi" class="field"><option value="">Semua</option>@foreach ($rekap as $r)<option value="{{ $r['p']->id }}">{{ $r['p']->nama_singkat }}</option>@endforeach</select></div>
        <div><label for="ckBelum" class="lbl">Tampilkan</label>
            <select id="ckBelum" wire:model.live="belum" class="field"><option value="">Semua lulusan</option>@foreach ($langkah as $k => $label)<option value="{{ $k }}">Belum: {{ $label }}</option>@endforeach<option value="masalah">Ditandai bermasalah</option></select></div>
        <div><label for="ckCari" class="lbl">Cari nama atau NIM</label><input id="ckCari" wire:model.live.debounce.300ms="cari" class="field"></div>
    </section>

    <section class="card p-4 sm:p-5 space-y-3" aria-labelledby="ckDaftar">
        <h2 id="ckDaftar" class="font-head font-extrabold text-[18px]">{{ $daftar->count() }} lulusan</h2>
        <div class="relative overflow-x-auto">
            <table class="tbl min-w-[1180px]">
                <thead><tr><th class="w-12">No</th><th>Nama</th><th>Langkah berikutnya</th><th>Program studi</th>@foreach ($langkah as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse ($daftar as $b)
                        @php $l = $b['l']; @endphp
                        <tr wire:key="c{{ $l->id }}">
                            <td>{{ $loop->iteration }}</td>
                            <td>@if ($bolehProfil)<a href="{{ route('admin.lulusan', $l) }}" class="font-semibold hover:underline">{{ $l->nama }}</a>@else<span class="font-semibold">{{ $l->nama }}</span>@endif<br><span class="text-[13px] text-muted">{{ $l->nim }}</span></td>
                            <td>@if ($b['berikutnya'] === 'Selesai')<span class="pill bg-teal-soft text-teal-ink">Selesai</span>@else{{ $b['berikutnya'] }}@endif</td>
                            <td>{{ $l->prodi->nama_singkat }}</td>
                            @foreach ($langkah as $k => $label)
                                <td>@if ($b['ok'][$k])<span class="font-bold text-teal-ink" aria-hidden="true">✓</span><span class="sr-only">Sudah</span>@else<span class="text-muted" aria-hidden="true">–</span><span class="sr-only">Belum</span>@endif</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-muted">Tidak ada lulusan pada pilihan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @endif
</div>
