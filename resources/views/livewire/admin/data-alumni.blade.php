<div class="max-w-[1400px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Data alumni</h1>
        <p class="text-body mt-1 max-w-[860px]">Semua lulusan per program studi, termasuk yang ijazahnya masih diproses. Kontak diambil dari data lulusan, atau dari akun tracer bila kosong. Status tracer mengikuti impor tracer terbaru dan isian manual petugas{{ $imporTracer ? ' (per '.\App\Support\Tanggal::indo($imporTracer->cakupan_per).')' : '' }}.
            @if ($terkunci) Anda melihat lulusan jurusan Anda saja. @endif</p>
    </div>

    <section class="card p-5 grid sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <div><label for="daTahun" class="lbl">Tahun lulus</label>
            <select id="daTahun" wire:model.live="tahun" class="field">@foreach ($semuaTahun as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></div>
        <div><label for="daGel" class="lbl">Gelombang yudisium</label>
            <select id="daGel" wire:model.live="gelombangId" class="field"><option value="">Semua</option>@foreach ($semuaGelombang as $g)<option value="{{ $g->id }}">{{ $g->nama }}</option>@endforeach</select></div>
        @unless ($terkunci)
            <div><label for="daJur" class="lbl">Jurusan</label>
                <select id="daJur" wire:model.live="jurusan" class="field"><option value="">Semua</option>@foreach ($semuaJurusan as $j)<option value="{{ $j->id }}">{{ $j->nama }}</option>@endforeach</select></div>
        @endunless
        <div><label for="daProdi" class="lbl">Program studi</label>
            <select id="daProdi" wire:model.live="prodi" class="field"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}">{{ $p->nama_singkat }}{{ $p->kelas === 'RPL' && ! str_contains($p->nama_singkat, 'RPL') ? ' (RPL)' : '' }}</option>@endforeach</select></div>
        <div><label for="daTracer" class="lbl">Tracer study</label>
            <select id="daTracer" wire:model.live="tracer" class="field"><option value="">Semua</option><option value="sudah">Sudah mengisi</option><option value="belum">Belum mengisi</option></select></div>
        <div><label for="daCari" class="lbl">Cari nama atau NIM</label><input id="daCari" wire:model.live.debounce.300ms="cari" class="field"></div>
    </section>

    <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
        <p class="text-[15px] flex-1"><b>{{ $jumlah }}</b> alumni · {{ $sudahTracer }} sudah mengisi tracer · {{ $jumlah - $sudahTracer }} belum</p>
        <p class="text-[14px] text-muted">@if ($nikLengkap) NIK ditampilkan lengkap untuk pengisian portal tracer SATUSEHAT. Akses halaman ini tercatat. @else NIK tersamar; NIK lengkap hanya untuk super admin dan admin tracer. @endif</p>
    </div>

    @forelse ($perProdi as $baris)
        @php $p = $baris->first()['l']->prodi; @endphp
        <section class="card p-5 space-y-3" wire:key="pr{{ $p->id }}">
            <div class="flex flex-wrap items-baseline gap-x-3">
                <h2 class="font-head font-extrabold text-[18px]">{{ $p->nama_singkat }}</h2>
                <p class="text-[14px] text-muted">Jurusan {{ $p->jurusan->nama }} · {{ $baris->count() }} alumni · {{ $baris->where('tracer', 'sudah')->count() }} sudah tracer</p>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl min-w-[1400px]">
                    <thead><tr>
                        <th class="w-12">No</th><th>Nama</th><th>NIM</th><th>Program studi</th><th>Tanggal yudisium</th><th>Tanggal wisuda</th>
                        <th>NIK</th><th>No. WhatsApp</th><th>Email</th><th>Tracer</th><th>Tahap ijazah</th><th>Riwayat organisasi</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($baris as $b)
                            @php $l = $b['l']; @endphp
                            <tr wire:key="al{{ $l->id }}">
                                <td>{{ $loop->iteration }}</td>
                                <td class="font-semibold"><a href="{{ route('admin.lulusan', $l) }}" class="hover:underline">{{ $l->nama }}</a></td>
                                <td class="whitespace-nowrap">{{ $l->nim }}</td>
                                <td>{{ $l->prodi->nama_singkat }}</td>
                                <td class="whitespace-nowrap">{{ $b['yudisium'] }}</td>
                                <td class="whitespace-nowrap">{{ $b['wisuda'] }}</td>
                                <td class="whitespace-nowrap font-mono text-[14px]">{{ $b['nik'] }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($b['wa'] && ($nomor = \App\Services\Kontak::wa($b['wa'])))
                                        <a href="https://wa.me/{{ $nomor }}" target="_blank" rel="noopener" class="hover:underline">{{ $b['wa'] }}</a>
                                    @else {{ $b['wa'] ?: '–' }} @endif
                                </td>
                                <td class="whitespace-nowrap">@if ($b['email'])<a href="mailto:{{ $b['email'] }}" class="hover:underline">{{ $b['email'] }}</a>@else – @endif</td>
                                <td class="whitespace-nowrap">
                                    @if ($b['tracer'] === 'sudah') <span class="pill bg-teal-soft text-teal-ink">Sudah</span>
                                    @elseif ($b['tracer'] === 'akun') <span class="pill bg-warn-bg text-warn-ink">Akun ada, belum isi</span>
                                    @else <span class="pill bg-warn-bg text-warn-ink">Belum</span> @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $l->tahap->label() }}</td>
                                <td class="text-[14px]">@forelse ($l->riwayatOrganisasi as $r)<div>{{ $r->organisasi }} · {{ $r->peran }}</div>@empty – @endforelse</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <p class="card p-5 text-muted">Tidak ada alumni pada pilihan ini.</p>
    @endforelse
</div>
