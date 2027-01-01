@php use App\Enums\TahapIjazah; use App\Support\Tanggal; @endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 space-y-5">
    <div>
        <h1 class="h2">{{ $akademik ? 'Status ijazah' : 'Status cetak ijazah' }}</h1>
        <p class="text-body mt-1">{{ $akademik ? 'Ubah tahap satuan atau massal, cetak per prodi. Baris merah belum bisa naik tahap; alasannya tertulis.' : 'Tampilan baca saja: sudah/belum cetak per lulusan jurusan Anda.' }}</p>
    </div>

    @if ($ringkas->isNotEmpty())
        <div class="flex gap-2.5 overflow-x-auto pb-1">
            @foreach ($ringkas as $r)
                <div class="card px-4 py-3 shrink-0 text-[14px]"><span class="font-semibold">{{ $r['p']->nama_singkat }}</span><br><span class="text-muted">{{ $r['cetak'] }} dari {{ $r['n'] }} tercetak</span></div>
            @endforeach
        </div>
    @endif

    <div class="card p-4 flex flex-wrap gap-3 items-end">
        <div class="flex-[1_1_200px]"><label for="sCari" class="lbl text-[13px]">Cari nama atau NIM</label><input id="sCari" wire:model.live.debounce.400ms="cari" class="field min-h-[44px]"></div>
        <div class="max-w-full"><label for="sGel" class="lbl text-[13px]">Gelombang</label>
            <select id="sGel" wire:model.live="gelombang" class="field min-h-[44px] w-auto max-w-full pr-8"><option value="">Semua</option>@foreach ($semuaGelombang as $g)<option value="{{ $g->id }}">{{ $g->label() }}</option>@endforeach</select></div>
        <div class="max-w-full"><label for="sProdi" class="lbl text-[13px]">Program studi</label>
            <select id="sProdi" wire:model.live="prodi" class="field min-h-[44px] w-auto max-w-full pr-8"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}">{{ $p->nama_singkat }}</option>@endforeach</select></div>
        <div><label for="sTahap" class="lbl text-[13px]">Tahap</label>
            <select id="sTahap" wire:model.live="tahap" class="field min-h-[44px] w-auto pr-8"><option value="">Semua</option>@foreach (TahapIjazah::cases() as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select></div>
        <div><label for="sPin" class="lbl text-[13px]">PIN</label>
            <select id="sPin" wire:model.live="pin" class="field min-h-[44px] w-auto pr-8"><option value="">Semua</option><option value="belum">Belum ada PIN</option><option value="ada">Sudah ada PIN</option></select></div>
    </div>

    @if ($tanpaPin > 0 && $pin !== 'belum')
        <div class="rounded-xl bg-warn-bg text-warn-ink px-4 py-3 flex flex-wrap gap-3 items-center" role="status">
            <p class="flex-1 text-[15px]"><b>{{ $tanpaPin }} lulusan belum ada PIN</b>{{ $gelombang ? ' di gelombang ini' : '' }}: ijazahnya belum bisa dicetak maupun dicatat diterima.</p>
            <button type="button" wire:click="$set('pin', 'belum')" class="btn-outline btn-sm">Tampilkan</button>
        </div>
    @endif
    @if ($akademik)
        <p class="text-[14px]"><a href="{{ route('admin.tanda-terima.massal', array_filter(['gel' => $gelombang])) }}" class="underline font-semibold">Catat ijazah yang sudah diberikan saat wisuda → Tanda terima wisuda massal</a></p>
    @endif

    @if ($akademik)
        <div data-panduan="status-tahap" class="card p-4 flex flex-wrap gap-3 items-center">
            <label class="flex items-center gap-2 min-h-[44px] font-semibold text-[15px]">
                <input type="checkbox" class="w-5 h-5 accent-teal" x-on:change="$wire.pilihSemua($event.target.checked, @js($daftar->pluck('id')))">Pilih semua yang tampil
            </label>
            <span class="text-[14px] text-muted">{{ count(array_filter($pilih)) }} dipilih</span>
            <div class="ml-auto flex flex-wrap gap-2 items-center">
                <label for="sBulk" class="sr-only">Tahap tujuan</label>
                <select id="sBulk" wire:model="tahapMassal" class="field min-h-[44px] w-auto pr-8">
                    <option value="">Ubah tahap ke…</option>
                    @foreach ([TahapIjazah::SiapCetak, TahapIjazah::ProsesTtdKajur, TahapIjazah::ProsesTtdDirektur, TahapIjazah::SiapDiambil] as $t)
                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                    @endforeach
                </select>
                <button wire:click="terapkan" class="btn-primary btn-sm">Terapkan ke terpilih</button>
            </div>
            @error('tahapMassal') <p class="err w-full">{{ $message }}</p> @enderror
        </div>

        @if ($ditolak)
            <div class="err space-y-1" role="status">
                <p>Dilewati:</p>
                <ul class="list-disc pl-5">@foreach ($ditolak as $d)<li>{{ $d['nim'] }} {{ $d['nama'] }} — {{ $d['alasan'] }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($prodi && $gelombang)
            <form method="POST" action="{{ route('admin.cetak.prodi') }}" target="_blank" class="card p-4 flex flex-wrap gap-3 items-end">
                @csrf
                <input type="hidden" name="prodi_id" value="{{ $prodi }}"><input type="hidden" name="gelombang_id" value="{{ $gelombang }}">
                <p class="flex-[1_1_260px] text-[15px]">Cetak semua yang <strong>siap cetak</strong> dan belum pernah dicetak di prodi + gelombang ini. Yang belum lengkap dilewati (alasan di daftar).</p>
                @if ($printer->isNotEmpty())
                    <div><label class="lbl text-[13px]" for="prnP">Printer</label><select id="prnP" name="printer_id" class="field min-h-[44px] w-auto"><option value="">Tanpa offset</option>@foreach ($printer as $p)<option value="{{ $p->id }}">{{ $p->nama }}</option>@endforeach</select></div>
                @endif
                <button class="btn-navy btn-sm">Cetak per prodi (PDF)</button>
            </form>
        @else
            <p class="text-[14px] text-muted">Pilih gelombang dan program studi untuk mencetak per prodi. <a class="underline" href="{{ route('admin.cetak.uji') }}" target="_blank">Halaman uji printer</a></p>
        @endif
    @endif

    <div class="card overflow-x-auto">
        <table class="tbl min-w-[860px]" data-urut="server">
            <thead>
                <tr>
                    @if ($akademik)<th class="w-10"><span class="sr-only">Pilih</span></th>@endif
                    <th class="w-12">No</th>
                    <x-th-urut kolom="nama" :urut="$urut" :arah="$arah">Nama</x-th-urut>
                    <x-th-urut kolom="nim" :urut="$urut" :arah="$arah">NIM</x-th-urut>
                    <x-th-urut kolom="ttl" :urut="$urut" :arah="$arah">Tempat, tanggal lahir</x-th-urut>
                    <x-th-urut kolom="tahap" :urut="$urut" :arah="$arah">Status</x-th-urut>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($daftar as $l)
                @php $kurang = $alasan[$l->id] ?? []; $merah = $l->masalah_terbuka || ($kurang && $l->tahap->value < TahapIjazah::Tercetak->value && $l->tahap->minimal(TahapIjazah::DisetujuiJurusan)); @endphp
                <tr wire:key="l{{ $l->id }}" @class(['bg-warn-bg' => $merah])>
                    @if ($akademik)
                        <td><input type="checkbox" wire:model.live="pilih.{{ $l->id }}" class="w-5 h-5 accent-teal" aria-label="Pilih {{ $l->nama }}"></td>
                    @endif
                    <td class="text-muted">{{ $daftar->firstItem() + $loop->index }}</td>
                    <td>
                        <span class="font-semibold">{{ $l->nama }}</span>
                        <div class="text-[13px] text-muted">{{ $l->prodi->nama_singkat }}</div>
                    </td>
                    <td class="whitespace-nowrap">{{ $l->nim }}</td>
                    <td>{{ trim(($l->tempat_lahir ?: '').($l->tanggal_lahir ? ', '.Tanggal::indo(\Carbon\Carbon::parse($l->tanggal_lahir)) : ''), ', ') ?: '—' }}</td>
                    <td>
                        <span class="pill bg-cream whitespace-nowrap">{{ $l->tahap->label() }}</span>
                        @if ($kurang && ! $l->tahap->minimal(TahapIjazah::Tercetak))
                            <div class="text-[13px] text-warn-ink mt-1">{{ implode(' · ', $kurang) }}</div>
                        @elseif ($c = $l->cetak->first())
                            <div class="text-[13px] text-muted mt-1">Tercetak {{ Tanggal::indo($c->dicetak_at) }}</div>
                        @endif
                    </td>
                    <td class="whitespace-nowrap">
                        <div class="flex flex-col items-start gap-1.5">
                            <a href="{{ route('admin.lulusan', $l) }}" class="btn-outline btn-sm">Detail</a>
                            @if ($akademik && in_array($l->tahap, [TahapIjazah::SiapDiambil, TahapIjazah::Diterima], true) && ! $l->masalah_terbuka)
                                <a href="{{ route('admin.tanda-terima', ['nim' => $l->nim]) }}" class="btn-primary btn-sm">Tanda terima</a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $akademik ? 7 : 6 }}" class="text-muted">Tidak ada lulusan untuk filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftar->links() }}
</div>
