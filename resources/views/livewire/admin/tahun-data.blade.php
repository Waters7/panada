@php use App\Livewire\Admin\TahunData as T; use App\Support\Tanggal; @endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Tahun data</h1>
        <p class="text-body mt-1 max-w-[820px]">Tahun aktif adalah tahun yang tampil lebih dulu di setiap halaman. Data tahun lain tidak dihapus dan tetap bisa dibuka lewat pilihan tahun atau gelombang.</p>
    </div>

    @if (session('pesan'))<p class="ok" role="status">{{ session('pesan') }}</p>@endif
    @if (session('galat'))<p class="err" role="alert">{{ session('galat') }}</p>@endif

    @if ($daftarTahun->isEmpty())
        <p class="card p-5 text-muted">Belum ada gelombang. Buat gelombang pertama di Data Master.</p>
    @else
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3" role="group" aria-label="Pilih tahun">
        @foreach ($daftarTahun as $t)
            @php $n = (int) ($per[$t]->n ?? 0); $s = (int) ($per[$t]->selesai ?? 0); @endphp
            <button type="button" wire:key="th{{ $t }}" wire:click="$set('tahun', {{ $t }})" aria-pressed="{{ $tahun === $t ? 'true' : 'false' }}" @class(['card p-4 text-left', 'ring-2 ring-teal' => $tahun === $t])>
                <span class="flex items-center justify-between gap-2"><span class="font-head font-extrabold text-[22px]">{{ $t }}</span>
                    <span @class(['pill', 'bg-teal-soft text-teal-ink' => $t === $aktif, 'bg-field text-muted' => $t !== $aktif])>{{ $t === $aktif ? 'Tahun aktif' : ($t > $aktif ? 'Disiapkan' : 'Tahun lalu') }}</span></span>
                <span class="block text-[15px] mt-1">{{ $gelombang[$t]->count() }} gelombang · {{ $n }} lulusan</span>
                <span class="block text-[14px] text-muted">{{ $n ? "{$s} ijazah diterima, ".($n - $s).' belum' : 'Belum ada data' }}</span>
            </button>
        @endforeach
    </div>

    @if ($boleh && $berikutnya)
        <div class="card p-4 sm:p-5 flex flex-wrap items-center gap-3">
            <p class="flex-[1_1_320px] text-body">Wadah {{ $berikutnya }} belum ada. Gelombang "Tahap" disalin dari tahun sebelumnya dengan tanggal yang belum ditetapkan.</p>
            <button type="button" wire:click="siapkan" wire:loading.attr="disabled" class="btn-primary">Siapkan wadah {{ $berikutnya }}</button>
        </div>
    @endif

    <section class="card p-4 sm:p-5 space-y-4" aria-labelledby="tdTahun">
        <div class="flex flex-wrap items-center gap-2.5">
            <h2 id="tdTahun" class="font-head font-extrabold text-[20px] mr-auto">Data {{ $tahun }}</h2>
            @foreach ($tautan as [$_, $rute, $label])<a href="{{ route($rute, ['tahun' => $tahun]) }}" class="btn-outline btn-sm">{{ $label }}</a>@endforeach
            <button type="button" wire:click="ekspor" class="btn-outline btn-sm">Unduh rekap Excel</button>
            @if ($boleh && $tahun !== $aktif)<button type="button" wire:click="jadikanAktif({{ $tahun }})" wire:confirm="Jadikan {{ $tahun }} tahun aktif? Dasbor, beranda, dan pilihan bawaan pindah ke {{ $tahun }}. Data tahun lain tetap bisa dibuka." class="btn-primary btn-sm">Jadikan tahun aktif</button>@endif
        </div>
        <div class="relative overflow-x-auto">
            <table class="tbl min-w-[640px]">
                <thead><tr><th>Gelombang</th><th>Tahun akademik</th><th>Nomor SK</th><th>Tanggal lulus</th><th>Wisuda</th></tr></thead>
                <tbody>@foreach ($gelombang[$tahun] as $g)
                    <tr wire:key="tg{{ $g->id }}"><td class="font-semibold">{{ $g->nama }}</td><td>{{ $g->tahun_akademik }}</td><td>{{ $g->nomor_sk ?? '–' }}</td>
                        <td>@if ($g->tanggal_sementara)<span class="pill bg-warn-bg text-warn-ink">Belum ditetapkan</span>@else{{ Tanggal::indo($g->tanggal_lulus) }}@endif</td><td>{{ Tanggal::indo($g->tanggal_wisuda) ?: '–' }}</td></tr>
                @endforeach</tbody>
            </table>
        </div>
        @if ($boleh)<p class="text-[15px]"><a href="{{ route('admin.master') }}" class="underline inline-flex items-center min-h-[44px]">Ubah gelombang di Data Master</a></p>@endif
    </section>

    @if (($per[$tahun]->n ?? 0) > 0)
    <section class="card p-4 sm:p-5 space-y-4" aria-labelledby="tdSisa">
        <h2 id="tdSisa" class="font-head font-extrabold text-[20px]">Yang belum selesai di {{ $tahun }}: {{ $jumlahSisa->sum() }} lulusan</h2>
        @if ($jumlahSisa->isEmpty())
            <p class="text-body">Semua ijazah {{ $tahun }} sudah diterima.</p>
        @else
            <div class="flex flex-wrap gap-2" role="group" aria-label="Saring menurut sisa pekerjaan">
                @foreach (T::SISA as $k => $label)
                    @if ($jumlahSisa[$k] ?? 0)<button type="button" wire:key="ts{{ $k }}" wire:click="$set('sisa', '{{ $sisa === $k ? '' : $k }}')" aria-pressed="{{ $sisa === $k ? 'true' : 'false' }}" @class(['pill min-h-[44px] px-4', 'bg-teal-soft text-teal-ink ring-2 ring-teal' => $sisa === $k, 'bg-field text-ink' => $sisa !== $k])>{{ $label }} · {{ $jumlahSisa[$k] }}</button>@endif
                @endforeach
            </div>
            <div class="relative overflow-auto max-h-[560px]" tabindex="0" role="region" aria-label="Daftar lulusan yang belum selesai">
                <table class="tbl min-w-[760px]">
                    <thead><tr><th>NIM</th><th>Nama</th><th>Program studi</th><th>Gelombang</th><th>Sisa</th></tr></thead>
                    <tbody>@foreach ($belum as $b)
                        <tr wire:key="tb{{ $b['l']->id }}"><td>{{ $b['l']->nim }}</td>
                            <td>@if ($bolehProfil)<a href="{{ route('admin.lulusan', $b['l']) }}" class="underline inline-flex items-center min-h-[44px]">{{ $b['l']->nama }}</a>@else{{ $b['l']->nama }}@endif</td>
                            <td>{{ $b['l']->prodi->nama_singkat }}</td><td>{{ $b['l']->gelombang->nama }}</td><td>{{ T::SISA[$b['s']] }}</td></tr>
                    @endforeach</tbody>
                </table>
            </div>
        @endif
    </section>
    @endif

    @if ($boleh && ($per[$tahun]->n ?? 0) > 0)
    <section class="card p-4 sm:p-5 space-y-3" aria-labelledby="tdArsip">
        <h2 id="tdArsip" class="font-head font-extrabold text-[20px]">Arsip {{ $tahun }}</h2>
        <p class="text-body max-w-[820px]">Salinan basis data dan berkas (tanda tangan, foto, SK, tanda terima) pada saat arsip dibuat. Disimpan terus di server, tidak ikut terhapus seperti cadangan harian. Data aslinya tidak berubah.</p>
        @if ($arsip->isEmpty())<p class="text-muted">Belum ada arsip.</p>
        @else<ul class="space-y-1 text-[15px]">@foreach ($arsip as $a)<li class="break-all">{{ $a['nama'] }} · {{ number_format($a['mb'], 1, ',', '.') }} MB · {{ \Carbon\Carbon::createFromTimestamp($a['waktu'], config('app.timezone'))->format('d/m/Y H.i') }}</li>@endforeach</ul>@endif
        <button type="button" wire:click="arsipkan({{ $tahun }})" wire:loading.attr="disabled" class="btn-outline">Buat arsip {{ $tahun }}</button>
    </section>
    @endif
    @endif
</div>
