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
        <div><label for="sGel" class="lbl text-[13px]">Gelombang</label>
            <select id="sGel" wire:model.live="gelombang" class="field min-h-[44px] w-auto pr-8"><option value="">Semua</option>@foreach ($semuaGelombang as $g)<option value="{{ $g->id }}">{{ $g->label() }}</option>@endforeach</select></div>
        <div><label for="sProdi" class="lbl text-[13px]">Program studi</label>
            <select id="sProdi" wire:model.live="prodi" class="field min-h-[44px] w-auto pr-8"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}">{{ $p->nama_singkat }}</option>@endforeach</select></div>
        <div><label for="sTahap" class="lbl text-[13px]">Tahap</label>
            <select id="sTahap" wire:model.live="tahap" class="field min-h-[44px] w-auto pr-8"><option value="">Semua</option>@foreach (TahapIjazah::cases() as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select></div>
    </div>

    @if ($akademik)
        <div class="card p-4 flex flex-wrap gap-3 items-center">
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

    <div class="space-y-2.5">
        @forelse ($daftar as $l)
            @php $kurang = $alasan[$l->id] ?? []; $merah = $l->masalah_terbuka || ($kurang && $l->tahap->value < TahapIjazah::Tercetak->value && $l->tahap->minimal(TahapIjazah::DisetujuiJurusan)); @endphp
            <div wire:key="l{{ $l->id }}" @class(['card p-4 flex flex-wrap items-center gap-3', 'border-warn-line bg-warn-bg' => $merah])>
                @if ($akademik)
                    <input type="checkbox" wire:model.live="pilih.{{ $l->id }}" class="w-5 h-5 accent-teal" aria-label="Pilih {{ $l->nama }}">
                @endif
                <div class="flex-[1_1_240px]">
                    <a href="{{ route('admin.lulusan', $l) }}" class="font-head font-bold underline-offset-2 hover:underline">{{ $l->nama }}</a>
                    <p class="text-[14px] text-muted">{{ $l->nim }} · {{ $l->prodi->nama_singkat }} · PIN {{ $l->pin_hash ? 'terisi' : 'kosong' }}</p>
                    @if ($kurang && ! $l->tahap->minimal(TahapIjazah::Tercetak))
                        <p class="text-[14px] text-warn-ink">{{ implode(' · ', $kurang) }}</p>
                    @endif
                </div>
                <div class="text-[14px] text-right">
                    <span class="pill bg-cream">{{ $l->tahap->label() }}</span>
                    @if ($akademik && in_array($l->tahap, [TahapIjazah::SiapDiambil, TahapIjazah::Diterima], true) && ! $l->masalah_terbuka)
                        <a href="{{ route('admin.tanda-terima', ['nim' => $l->nim]) }}" class="btn-outline btn-sm ms-1">Tanda terima</a>
                    @endif
                    <p class="text-muted mt-1">
                        @if ($c = $l->cetak->first())
                            Tercetak {{ Tanggal::indo($c->dicetak_at) }} oleh {{ $c->user->name }}
                        @else
                            Belum cetak
                        @endif
                    </p>
                </div>
            </div>
        @empty
            <p class="card p-5 text-muted">Tidak ada lulusan untuk filter ini.</p>
        @endforelse
    </div>
    {{ $daftar->links() }}
</div>
