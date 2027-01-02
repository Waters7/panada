@php use App\Livewire\Admin\MonitoringTandaTerima as M; use App\Support\Tanggal; $status = M::STATUS;
    $pill = ['loket' => 'bg-teal-soft text-teal-ink', 'wisuda' => 'bg-teal-soft text-teal-ink', 'isian' => 'bg-field text-ink ring-1 ring-teal', 'siap' => 'bg-warn-bg text-warn-ink', 'proses' => 'bg-field text-muted'];
    $persen = fn ($a, $n) => $n > 0 ? (int) floor($a * 100 / $n) : 0; @endphp
<div class="max-w-[1320px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Monitoring tanda terima</h1>
        <p class="text-body mt-1 max-w-[820px]">Siapa yang sudah tanda tangan tanda terima ijazah dan siapa yang belum, per tahun dan gelombang. "Sudah TTD" = diterima di loket, diterima saat wisuda, atau sudah mengisi dan tanda tangan di HP.</p>
    </div>

    @if ($daftarTahun->isEmpty())
        <p class="card p-5 text-muted">Belum ada lulusan.</p>
    @else
    <section data-panduan="pantau-terima" class="card p-4 sm:p-5 space-y-3" aria-labelledby="mtTahun">
        <div class="flex flex-wrap items-end gap-3">
            <div class="w-40"><label for="mtTahunPilih" id="mtTahun" class="lbl">Tahun wisuda</label>
                <select id="mtTahunPilih" wire:model.live="tahun" class="field">@foreach ($daftarTahun as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></div>
            <p class="text-[15px] pb-3"><b>{{ $total['sudah'] }}</b> dari {{ $total['n'] }} sudah TTD ({{ $persen($total['sudah'], $total['n']) }}%) · <b>{{ $total['belum'] }}</b> belum{{ $gelTerpilih ? ' · '.$gelTerpilih->nama : '' }}</p>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3" role="group" aria-label="Pilih gelombang">
            @foreach ($perGelombang as $r)
                @php $aktif = $gelombang === (string) $r['g']->id; @endphp
                <button type="button" wire:key="mg{{ $r['g']->id }}" wire:click="pilihGelombang({{ $r['g']->id }})" aria-pressed="{{ $aktif ? 'true' : 'false' }}"
                    @class(['card p-4 text-left', 'ring-2 ring-teal' => $aktif])>
                    <span class="block font-head font-bold">{{ $r['g']->nama }}</span>
                    <span class="block text-[14px] text-muted">{{ $r['g']->tanggal_wisuda ? 'Wisuda '.Tanggal::indo($r['g']->tanggal_wisuda) : 'Yudisium '.Tanggal::indo($r['g']->tanggal_lulus) }}</span>
                    <span class="block text-[15px] mt-1"><b>{{ $r['sudah'] }}</b> dari {{ $r['n'] }} sudah TTD · {{ $r['belum'] }} belum</span>
                    <span class="block h-2 mt-2 rounded-full bg-field overflow-hidden" aria-hidden="true"><span class="block h-full bg-teal" style="width: {{ $persen($r['sudah'], $r['n']) }}%"></span></span>
                </button>
            @endforeach
        </div>
        <p class="text-[14px] text-muted">Tekan kartu gelombang untuk melihat gelombang itu saja; tekan lagi untuk semua gelombang tahun {{ $tahun }}.</p>
    </section>

    <section class="card p-4 sm:p-5 space-y-3" aria-labelledby="mtRekap">
        <h2 id="mtRekap" class="font-head font-extrabold text-[18px]">Rekap per program studi · {{ $gelTerpilih?->nama ?? 'semua gelombang '.$tahun }}</h2>
        <div class="relative overflow-x-auto">
            <table class="tbl min-w-[900px]">
                <thead><tr><th>Program studi</th><th>Lulusan</th><th>Sudah TTD</th><th>Belum</th>@foreach ($status as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($rekapProdi as $r)
                        <tr wire:key="mp{{ $r['p']->id }}">
                            <td><button type="button" wire:click="$set('prodi', '{{ $prodi === (string) $r['p']->id ? '' : $r['p']->id }}')" aria-pressed="{{ $prodi === (string) $r['p']->id ? 'true' : 'false' }}" @class(['text-left underline min-h-[44px]', 'font-bold' => $prodi === (string) $r['p']->id])>{{ $r['p']->nama_singkat }}</button></td>
                            <td>{{ $r['n'] }}</td>
                            <td class="whitespace-nowrap">@if ($r['sudah'] === $r['n'])<span class="pill bg-teal-soft text-teal-ink">✓ {{ $r['n'] }}</span>@else<b>{{ $r['sudah'] }}</b>@endif</td>
                            <td>@if ($r['belum'] > 0)<span class="pill bg-warn-bg text-warn-ink">{{ $r['belum'] }}</span>@else–@endif</td>
                            @foreach ($status as $k => $label)<td>{{ $r['per'][$k] ?: '–' }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card p-5 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div><label for="mtGel" class="lbl">Gelombang</label>
            <select id="mtGel" wire:model.live="gelombang" class="field"><option value="">Semua gelombang {{ $tahun }}</option>@foreach ($perGelombang as $r)<option value="{{ $r['g']->id }}">{{ $r['g']->nama }}</option>@endforeach</select></div>
        <div><label for="mtProdi" class="lbl">Program studi</label>
            <select id="mtProdi" wire:model.live="prodi" class="field"><option value="">Semua</option>@foreach ($rekapProdi as $r)<option value="{{ $r['p']->id }}">{{ $r['p']->nama_singkat }}</option>@endforeach</select></div>
        <div><label for="mtStatus" class="lbl">Tampilkan</label>
            <select id="mtStatus" wire:model.live="status" class="field">
                <option value="">Semua lulusan</option><option value="sudah">Sudah TTD</option><option value="belum">Belum TTD</option>
                @foreach ($status as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
            </select></div>
        <div><label for="mtCari" class="lbl">Cari nama atau NIM</label><input id="mtCari" wire:model.live.debounce.300ms="cari" class="field"></div>
    </section>

    <section class="card p-4 sm:p-5 space-y-3" aria-labelledby="mtDaftar">
        <h2 id="mtDaftar" class="font-head font-extrabold text-[18px]">{{ $daftar->count() }} lulusan</h2>
        <div class="relative overflow-x-auto">
            <table class="tbl min-w-[1000px]">
                <thead><tr><th class="w-12">No</th><th>Nama</th><th>Program studi</th><th>Gelombang</th><th>Status</th><th>Diterima</th><th>Penerima</th><th>Petugas</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $b)
                        @php $l = $b['l']; $tt = $l->tandaTerima; $isi = $l->pengisianTandaTerima; @endphp
                        <tr wire:key="ml{{ $l->id }}">
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="font-semibold">{{ $l->nama }}</span><br><span class="text-[13px] text-muted">{{ $l->nim }}</span></td>
                            <td>{{ $l->prodi->nama_singkat }}</td>
                            <td class="whitespace-nowrap">{{ $l->gelombang->nama }}</td>
                            <td><span class="pill {{ $pill[$b['s']] }}">{{ in_array($b['s'], M::SUDAH, true) ? '✓ ' : '' }}{{ $status[$b['s']] }}</span>
                                @if ($b['s'] === 'proses')<br><span class="text-[13px] text-muted">{{ $l->tahap->label() }}</span>@endif</td>
                            <td class="whitespace-nowrap">
                                @if ($tt){{ Tanggal::indo($tt->diterima_at) }}<br><span class="text-[13px] text-muted">{{ $tt->diterima_at->format('H:i') }}{{ $tt->cara === 'wisuda' && $tt->acara_wisuda ? ' · '.$tt->acara_wisuda : '' }}</span>
                                @elseif ($isi)<span class="text-[13px] text-muted">Isi di HP {{ Tanggal::indo($isi->created_at) }}</span>
                                @else–@endif</td>
                            <td>
                                @if ($tt){{ $tt->penerima === 'wakil' ? 'Wakil: '.$tt->nama_wakil.' ('.$tt->hubungan_wakil.')' : ($tt->cara === 'wisuda' ? 'Lulusan (daftar terima wisuda)' : 'Lulusan sendiri') }}
                                @elseif ($isi){{ $isi->penerima === 'wakil' ? 'Wakil: '.$isi->nama_wakil : 'Lulusan sendiri' }}
                                @else–@endif</td>
                            <td>@if ($tt){{ $tt->petugas?->name ?? '–' }}@if ($bolehPdf)<br><a href="{{ route('admin.tanda-terima.pdf', $tt) }}" target="_blank" class="text-[14px] underline inline-flex min-h-[44px] items-center">PDF tanda terima</a>@endif
                                @elseif ($bolehPdf && in_array($b['s'], ['isian', 'siap'], true))<a href="{{ route('admin.tanda-terima', ['nim' => $l->nim]) }}" class="text-[14px] underline inline-flex min-h-[44px] items-center">Catat penyerahan</a>
                                @else–@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted">Tidak ada lulusan pada pilihan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @endif
</div>
