<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Isi PIN ijazah</h1>
        <p class="text-body mt-1 max-w-[820px]">Lulusan yang <b>belum punya PIN</b> dan ijazahnya belum dicetak. Ketik PIN di setiap baris, atau tempel dari Excel, lalu tekan <b>Simpan semua</b>. PIN 21 digit: {{ $kodePt }} + kode prodi + tahun lulus + nomor. PIN yang salah format atau sudah dipakai ditolak dan diberi tanda.
            @if ($this->petugas()->terbatasJurusan()) Anda melihat lulusan jurusan Anda saja. @endif</p>
    </div>

    @include('partials.pengingat-pin', ['pengingat' => $pengingat, 'bisaIsi' => true, 'aktif' => $gelombangId])

    <section data-panduan="pin-saring" class="card p-5 grid sm:grid-cols-3 gap-3">
        <div><label for="pGel" class="lbl">Gelombang</label>
            <select id="pGel" wire:model.live="gelombangId" class="field"><option value="">Semua</option>@foreach ($semuaGelombang as $g)<option value="{{ $g->id }}">{{ $g->nama }} · {{ $g->ketTanggal() }}</option>@endforeach</select></div>
        <div><label for="pProdi" class="lbl">Program studi</label>
            <select id="pProdi" wire:model.live="prodi" class="field"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}">{{ $p->nama_singkat }}{{ $p->kelas === 'RPL' ? ' (RPL)' : '' }}</option>@endforeach</select></div>
        <div><label for="pCari" class="lbl">Cari nama atau NIM</label><input id="pCari" wire:model.live.debounce.300ms="cari" class="field"></div>
    </section>

    <details data-panduan="pin-tempel" class="card p-5">
        <summary class="font-head font-bold cursor-pointer min-h-[44px] flex items-center">Tempel dari Excel (NIM dan PIN)</summary>
        <form wire:submit="terapkanTempel" class="space-y-3 mt-2">
            <label for="pTempel" class="lbl">Salin dua kolom dari Excel: NIM lalu PIN, satu lulusan per baris</label>
            <textarea id="pTempel" wire:model="tempel" rows="5" class="field py-3 font-mono text-[15px]" placeholder="711430122000	405025143012026200001"></textarea>
            <button class="btn-outline btn-sm">Masukkan ke tabel</button>
        </form>
    </details>

    @if ($hasil) <p data-panduan="pin-hasil" @class(['ok' => ! $galat, 'err' => (bool) $galat]) role="status">{{ $hasil }}</p> @endif

    <form wire:submit="simpan" class="space-y-3">
        <div class="flex flex-wrap items-center gap-3">
            <p class="flex-1 text-[15px]">{{ $jumlah }} lulusan belum punya PIN @if ($jumlah > count($daftar)) · tampil {{ count($daftar) }} pertama, saring per prodi untuk sisanya @endif</p>
            <button data-panduan="pin-simpan" class="btn-primary" wire:loading.attr="disabled" wire:target="simpan">Simpan semua</button>
        </div>
        <div data-panduan="pin-tabel" class="card overflow-x-auto">
            <table class="tbl min-w-[900px]">
                <thead><tr><th class="w-12">No</th><th>Nama</th><th>NIM</th><th>Program studi</th><th>Tahap</th><th class="no-sort w-[300px]">PIN (21 digit)</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $l)
                        <tr wire:key="p{{ $l->id }}">
                            <td>{{ $loop->iteration }}</td>
                            <td class="font-semibold"><a href="{{ route('admin.lulusan', $l) }}" class="hover:underline">{{ $l->nama }}</a></td>
                            <td>{{ $l->nim }}</td>
                            <td>{{ $l->prodi->nama_singkat }}<br><span class="text-[13px] text-muted">awal PIN {{ $kodePt }}{{ $l->prodi->kode_prodi }}{{ $l->gelombang->tanggal_lulus->format('Y') }}</span></td>
                            <td>{{ $l->tahap->label() }}</td>
                            <td>
                                <label for="pin{{ $l->id }}" class="sr-only">PIN {{ $l->nama }}</label>
                                <input id="pin{{ $l->id }}" wire:model="pins.{{ $l->id }}" inputmode="numeric" maxlength="25" autocomplete="off"
                                       class="field min-h-[44px] font-mono text-[15px]" placeholder="{{ $kodePt }}{{ $l->prodi->kode_prodi }}{{ $l->gelombang->tanggal_lulus->format('Y') }}…"
                                       @if (isset($galat[$l->id])) aria-invalid="true" aria-describedby="g{{ $l->id }}" @endif>
                                @if (isset($galat[$l->id])) <p id="g{{ $l->id }}" class="text-[13px] font-semibold text-warn-ink mt-1">{{ $galat[$l->id] }}</p> @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">Semua lulusan pada pilihan ini sudah punya PIN.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (count($daftar) > 8)
            <div class="flex justify-end"><button class="btn-primary" wire:loading.attr="disabled" wire:target="simpan">Simpan semua</button></div>
        @endif
    </form>
</div>
