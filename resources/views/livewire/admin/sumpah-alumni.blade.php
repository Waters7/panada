<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <p class="text-[14px] font-semibold text-teal-ink">Admin Direktorat · Bagian Akademik</p>
        <h1 class="font-serif font-bold text-[30px] sm:text-[38px] leading-tight">Sumpah profesi</h1>
        <p class="text-body mt-1 max-w-[760px]">Alumni prodi bersumpah per tahun dan gelombang. Naskah sumpah/janji dicetak sesuai format resmi (8,5 × 13 inci), satu halaman per alumni.</p>
    </div>
    <x-tab-sumpah aktif="admin.sumpah" />

    <section class="card p-5 space-y-4">
        <div data-panduan="sumpah-saring" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div><label for="fTahun" class="lbl">Tahun</label>
                <select id="fTahun" wire:model.live="tahun" class="field">@foreach ($daftarTahun as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></div>
            <div><label for="fGel" class="lbl">Gelombang</label>
                <select id="fGel" wire:model.live="gelombangId" class="field">@foreach ($gelombang as $i => $x)<option value="{{ $x->id }}">Gelombang {{ $i + 1 }} · {{ $x->nama }}</option>@endforeach</select></div>
            <div><label for="fProdi" class="lbl">Program studi</label>
                <select id="fProdi" wire:model.live="prodi" class="field"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}">{{ $p->nama_singkat }}</option>@endforeach</select></div>
            <div><label for="fAgama" class="lbl">Agama</label>
                <select id="fAgama" wire:model.live="agama" class="field"><option value="">Semua</option>@foreach ($semuaAgama as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach</select></div>
            <div><label for="fCari" class="lbl">Cari nama atau NIM</label><input id="fCari" wire:model.live.debounce.300ms="cari" class="field"></div>
        </div>

        @if ($g)
            <div data-panduan="sumpah-cetak" class="flex flex-wrap items-center gap-3">
                <p class="flex-1 text-[15px]">
                    <b>{{ $g->nama }}</b> · sumpah {{ \App\Support\Tanggal::indo($konteks['tanggal']) }} · {{ $jumlahSemua }} alumni, {{ $jumlahSiap }} siap cetak
                    @if ($g->tahap_sumprof)<span class="pill bg-teal-soft text-teal-ink">{{ $g->tahap_sumprof->label() }}</span>@endif
                </p>
                @if ($bisaDraf->isNotEmpty())
                    <a href="{{ route('admin.sumpah.naskah.gelombang', array_filter([$g, 'prodi' => $prodi, 'agama' => $agama ?: null, 'draf' => 1])) }}" target="_blank" class="btn-outline btn-sm">
                        Cetak draf {{ $prodi || $agama ? '(sesuai saringan)' : 'semua' }}</a>
                @endif
                <a href="{{ route('admin.sumpah.naskah.gelombang', array_filter([$g, 'prodi' => $prodi, 'agama' => $agama ?: null])) }}" target="_blank" class="btn-primary btn-sm">
                    Cetak naskah {{ $prodi || $agama ? '(sesuai saringan)' : 'semua' }}</a>
            </div>
            <p class="text-[14px] text-muted">Draf: nomor surat dikosongkan (PP.07.02/F.XXX/ … /{{ $konteks['tanggal']->format('Y') }}), bertanda DRAF, tanpa gambar tanda tangan.</p>
            @if ($jumlahSiap < $jumlahSemua)
                <p class="text-[14px] bg-warn-bg text-warn-ink rounded-xl px-4 py-3" role="status">{{ $jumlahSemua - $jumlahSiap }} alumni belum bisa dicetak; alasannya tertulis di kolom Status. Lengkapi di <a href="{{ route('admin.sumpah.pengaturan', ['gel' => $g->id]) }}" wire:navigate class="underline">Pengaturan format</a>.</p>
            @endif
            @if ($g->format_sumpah && ! ($konteks['format']['diperiksa'] ?? false))
                <p class="text-[14px] bg-warn-bg text-warn-ink rounded-xl px-4 py-3" role="status">Rohaniwan dan wakil organisasi profesi {{ $g->label() }} masih salinan dari {{ $konteks['format']['asal'] }}. Pastikan namanya di <a href="{{ route('admin.sumpah.pengaturan', ['gel' => $g->id]) }}" wire:navigate class="underline">Pengaturan format</a> sebelum mencetak.</p>
            @endif
        @endif
    </section>

    <div class="card overflow-x-auto">
        <table class="tbl min-w-[860px]">
            <thead><tr><th class="w-12">No</th><th>Nama</th><th>NIM</th><th>Program studi</th><th>Agama</th><th>Status naskah</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($daftar as $l)
                    <tr wire:key="l{{ $l->id }}" @class(['bg-warn-bg' => $kendala[$l->id] ?? null])>
                        <td>{{ $loop->iteration }}</td>
                        <td class="font-semibold">{{ $l->nama }}</td>
                        <td>{{ $l->nim }}</td>
                        <td>{{ $l->prodi->nama_singkat }}<br><span class="text-[13px] text-muted">{{ \App\Services\FormatSumprof::prodi($konteks['format'], $l->prodi_id)['op']['singkatan'] ?? '' }}</span></td>
                        <td>{{ $l->agama ?: '—' }}</td>
                        <td>@if ($kendala[$l->id] ?? null)<span class="text-warn-ink text-[14px]">{{ $kendala[$l->id] }}</span>@else<span class="pill bg-teal-soft text-teal-ink">Siap cetak</span>@endif</td>
                        <td>@unless ($kendala[$l->id] ?? null)<a href="{{ route('admin.sumpah.naskah.gelombang', [$g, 'lulusan' => $l->id]) }}" target="_blank" class="btn-outline btn-sm">Cetak</a>@endunless
                            @if ($bisaDraf->has($l->id))<a href="{{ route('admin.sumpah.naskah.gelombang', [$g, 'lulusan' => $l->id, 'draf' => 1]) }}" target="_blank" class="underline text-[14px] inline-flex items-center min-h-[44px] px-2">Draf</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-muted">Tidak ada alumni prodi bersumpah pada pilihan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
