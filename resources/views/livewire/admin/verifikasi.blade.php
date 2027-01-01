<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 space-y-5">
    <div class="flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-[220px]">
            <h1 class="h2">Verifikasi draft ijazah</h1>
            <p class="text-body mt-1">Pindai QR lembar verifikasi dengan kamera HP, atau ketik kode / cari NIM.</p>
        </div>
        <form wire:submit="bukaKode" class="flex flex-wrap gap-2 items-end">
            <div>
                <label for="kode" class="lbl text-[13px]">Kode verifikasi</label>
                <input id="kode" wire:model="kode" class="field min-h-[44px] w-[180px] uppercase" placeholder="PND-XXXXXX" autocomplete="off">
            </div>
            <button class="btn-navy btn-sm">Buka</button>
        </form>
    </div>
    @error('kode') <p class="err">{{ $message }}</p> @enderror

    <nav data-panduan="draft-status" class="subnav flex gap-2 overflow-x-auto pb-1" aria-label="Status verifikasi">
        @foreach ($tab as $k => $label)
            <a href="#" wire:click.prevent="$set('status', '{{ $k }}')" @if ($status === $k) aria-current="page" @endif>{{ $label }} · {{ $jumlah[$k] }}</a>
        @endforeach
    </nav>

    <div data-panduan="draft-cari" class="flex flex-wrap gap-3 items-end">
        <div class="flex-[1_1_220px]">
            <label for="cari" class="lbl text-[13px]">Cari nama atau NIM</label>
            <input id="cari" wire:model.live.debounce.400ms="cari" class="field min-h-[44px]">
        </div>
        <div>
            <label for="tahun" class="lbl text-[13px]">Tahun lulus</label>
            <select id="tahun" wire:model.live="tahun" class="field min-h-[44px] w-auto pr-8">
                <option value="">Semua</option>
                @foreach ($semuaTahun as $t) <option value="{{ $t }}">{{ $t }}</option> @endforeach
            </select>
        </div>
        <div class="max-w-full">
            <label for="gelombang" class="lbl text-[13px]">Gelombang</label>
            <select id="gelombang" wire:model.live="gelombang" class="field min-h-[44px] w-auto max-w-full pr-8">
                <option value="">Semua</option>
                @foreach ($semuaGelombang as $g) <option value="{{ $g->id }}">{{ $g->label() }}</option> @endforeach
            </select>
        </div>
        <div class="max-w-full">
            <label for="prodi" class="lbl text-[13px]">Program studi</label>
            <select id="prodi" wire:model.live="prodi" class="field min-h-[44px] w-auto max-w-full pr-8">
                <option value="">Semua</option>
                @foreach ($semuaProdi as $p) <option value="{{ $p->id }}">{{ $p->nama_singkat }}</option> @endforeach
            </select>
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="tbl min-w-[820px]" data-urut="server">
            <thead>
                <tr><th class="w-12">No</th><x-th-urut kolom="nama" :urut="$urut" :arah="$arah">Nama</x-th-urut><x-th-urut kolom="nim" :urut="$urut" :arah="$arah">NIM</x-th-urut><x-th-urut kolom="ttl" :urut="$urut" :arah="$arah">Tempat, tanggal lahir</x-th-urut><x-th-urut kolom="tahap" :urut="$urut" :arah="$arah">Status</x-th-urut><th>Aksi</th></tr>
            </thead>
            <tbody>
            @forelse ($daftar as $l)
                <tr wire:key="v{{ $l->id }}" @class(['bg-warn-bg' => $l->masalah_terbuka])>
                    <td class="text-muted">{{ $daftar->firstItem() + $loop->index }}</td>
                    <td><span class="font-semibold">{{ $l->nama }}</span><div class="text-[13px] text-muted">{{ $l->prodi->nama_singkat }} · {{ $l->gelombang?->label() }}</div></td>
                    <td class="whitespace-nowrap">{{ $l->nim }}</td>
                    <td>{{ trim(($l->tempat_lahir ?: '').($l->tanggal_lahir ? ', '.\App\Support\Tanggal::indo(\Carbon\Carbon::parse($l->tanggal_lahir)) : ''), ', ') ?: '—' }}</td>
                    <td>
                        <div class="flex flex-wrap gap-1.5">
                            <span class="pill bg-cream text-ink whitespace-nowrap">{{ $l->tahap->label() }}</span>
                            @if ($l->tahap === \App\Enums\TahapIjazah::DikirimLulusan && $l->verifikasiTerakhir)
                                @if ($l->verifikasiTerakhir->lembar_diterima_at)
                                    <span class="pill bg-teal-soft text-teal-ink">Lembar cetak diterima</span>
                                @else
                                    <span class="pill bg-warn-bg text-warn-ink">Lembar cetak belum diserahkan</span>
                                @endif
                            @endif
                            @if ($l->verifikasiTerakhir && ! $l->verifikasiTerakhir->semuaSesuai())
                                <span class="pill bg-warn-bg text-warn-ink">Ada koreksi</span>
                            @endif
                            @if ($l->masalah_terbuka)
                                <span class="pill bg-warn-bg text-warn-ink border border-warn-line">Bermasalah</span>
                            @endif
                        </div>
                    </td>
                    <td class="whitespace-nowrap">
                        <a href="{{ route('admin.lulusan', $l) }}" wire:navigate @if ($l->tahap === \App\Enums\TahapIjazah::DikirimLulusan) data-panduan="draft-buka" @endif class="{{ $l->tahap === \App\Enums\TahapIjazah::DikirimLulusan ? 'btn-primary' : 'btn-outline' }} btn-sm">{{ $l->tahap === \App\Enums\TahapIjazah::DikirimLulusan ? 'Verifikasi' : 'Detail' }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">Tidak ada lulusan di daftar ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftar->links() }}
</div>
