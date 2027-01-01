<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <p class="text-[14px] font-semibold text-teal-ink">Admin Direktorat · Bagian Akademik</p>
        <h1 class="font-serif font-bold text-[30px] sm:text-[38px] leading-tight">Pengaturan format sumprof</h1>
        <p class="text-body mt-1 max-w-[760px]">Isian naskah sumpah/janji profesi. Judul, isi ikrar, dan tata letak mengikuti naskah resmi; yang diatur di sini nama dan tanda tangan, organisasi profesi, tanggal, serta nomor surat. Setiap gelombang menyimpan formatnya sendiri, jadi naskah tahun lama tetap bisa dicetak ulang.</p>
    </div>
    <x-tab-sumpah aktif="admin.sumpah.pengaturan" />
    @if (session('pesan')) <p class="ok" role="status">{{ session('pesan') }}</p> @endif

    <section class="card p-5 space-y-4">
        <div class="grid lg:grid-cols-2 gap-5 items-end">
            <div data-panduan="sumpah-gelombang"><label for="pGel" class="lbl">Format untuk gelombang</label>
                <select id="pGel" wire:model.live="gelombangId" class="field">@foreach ($semuaGelombang as $x)<option value="{{ $x->id }}">{{ $x->label() }} · yudisium {{ $x->ketTanggal() }}</option>@endforeach</select></div>
            @if ($gelombang && $sumberSalin->isNotEmpty())
                <div data-panduan="sumpah-salin"><label for="pSalin" class="lbl">Salin dari gelombang lain</label>
                    <div class="flex gap-2">
                        <select id="pSalin" wire:model="salinDari" class="field"><option value="">Pilih gelombang</option>@foreach ($sumberSalin as $x)<option value="{{ $x->id }}">{{ $x->label() }} · yudisium {{ $x->ketTanggal() }}</option>@endforeach</select>
                        <button type="button" wire:click="salin" wire:confirm="Isian rohaniwan, organisasi profesi, dan tanda tangan {{ $gelombang->label() }} diganti dengan salinan gelombang yang dipilih. Lanjutkan?" class="btn-outline shrink-0">Salin</button>
                    </div>
                    @error('salinDari') <p class="err mt-1">{{ $message }}</p> @enderror</div>
            @endif
        </div>
        @if ($gelombang)
            @if (! $gelombang->format_sumpah)
                <p class="text-[14px] bg-warn-bg text-warn-ink rounded-xl px-4 py-3" role="status">Format {{ $gelombang->label() }} belum diatur. Isi di bawah, atau salin dari gelombang lain lalu ganti nama yang berbeda.</p>
            @elseif (! ($format['diperiksa'] ?? false))
                <p class="text-[14px] bg-warn-bg text-warn-ink rounded-xl px-4 py-3" role="status">Isian {{ $gelombang->label() }} masih salinan dari {{ $format['asal'] }}. Periksa nama dan tanda tangannya, lalu simpan.</p>
            @else
                <p class="text-[14px] text-muted">Format {{ $gelombang->label() }} sudah dipastikan. Perubahan di sini hanya berlaku untuk gelombang ini.</p>
            @endif
        @endif
    </section>

    <form wire:submit="simpan" class="space-y-5">
        <div class="grid lg:grid-cols-2 gap-5 items-start">
            <section data-panduan="sumpah-direktur" class="card p-5 space-y-3">
                <h2 class="font-head font-extrabold text-[18px]">Pengambil sumpah (Direktur)</h2>
                <p class="text-[15px]"><b>{{ $direktur?->nama_gelar ?? 'Belum ada direktur aktif di Data Master' }}</b>@if ($direktur)<br><span class="text-muted">NIP. {{ preg_replace('/\D/', '', $direktur->nip) }} · nama & NIP diambil dari Data Master → Penanda tangan</span>@endif</p>
                <div class="space-y-1">
                    <label for="tDir" class="lbl">Tanda tangan direktur (hanya untuk naskah sumprof)
                        @if ($format['ttd_direktur'])<span class="pill bg-teal-soft text-teal-ink">ada</span>@else<span class="pill bg-warn-bg text-warn-ink">belum ada</span>@endif</label>
                    <input id="tDir" type="file" accept="image/png,image/jpeg" wire:model="ttdDirektur" class="text-[14px] w-full">
                    @error('ttdDirektur') <p class="err">{{ $message }}</p> @enderror
                    @if ($format['ttd_direktur'])<button type="button" wire:click="hapusTtd('direktur')" wire:confirm="Hapus tanda tangan direktur?" class="text-[13px] underline text-muted min-h-[44px]">Hapus tanda tangan</button>@endif
                </div>
            </section>

            <section data-panduan="sumpah-surat" class="card p-5 space-y-3">
                <h2 class="font-head font-extrabold text-[18px]">Tanggal & nomor surat {{ $gelombang?->label() }}</h2>
                <div><label for="pTgl" class="lbl">Tanggal pengambilan sumpah</label>
                    <input id="pTgl" type="date" wire:model="tanggalSumpah" class="field">
                    <p class="text-[13px] text-muted mt-1">Kosongkan bila sama dengan tanggal yudisium ({{ \App\Support\Tanggal::indo($gelombang?->tanggal_lulus) }}).</p>
                    @error('tanggalSumpah') <p class="err mt-1">{{ $message }}</p> @enderror</div>
                <fieldset><legend class="lbl">Nomor surat sumpah profesi per agama (boleh kosong)</legend>
                    <div class="grid sm:grid-cols-2 gap-2">
                        @foreach ($nomor as $s => $v)
                            <div wire:key="n{{ $s }}"><label for="n{{ $s }}" class="text-[13px] font-semibold">{{ $s }} ({{ \App\Services\SumpahNaskahPdf::IKRAR[$s][0] }})</label><input id="n{{ $s }}" wire:model="nomor.{{ $s }}" class="field min-h-[44px]" placeholder="mis. 3752"></div>
                        @endforeach
                    </div>
                    <p class="text-[13px] text-muted mt-1">Cukup ketik nomor suratnya; saat disimpan menjadi PP.07.02/F.XXX/nomor/tahun. Satu nomor untuk semua lulusan seagama pada gelombang ini, apa pun prodinya. Protestan memakai nomor Kristen.</p></fieldset>
            </section>
        </div>

        <section data-panduan="sumpah-rohaniwan" class="card p-5 space-y-3">
            <h2 class="font-head font-extrabold text-[18px]">Rohaniwan (saksi kanan)</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($rohaniwan as $ag => $v)
                    <div class="space-y-1" wire:key="r{{ $ag }}">
                        <label for="r{{ $ag }}" class="lbl">Rohaniwan {{ $ag }}</label>
                        <input id="r{{ $ag }}" wire:model="rohaniwan.{{ $ag }}" class="field min-h-[44px]">
                        <label for="rt{{ $ag }}" class="block text-[13px] text-muted">Tanda tangan @if ($format['rohaniwan'][$ag]['ttd'])<span class="pill bg-teal-soft text-teal-ink">ada</span>@else<span class="pill bg-warn-bg text-warn-ink">belum ada</span>@endif</label>
                        <input id="rt{{ $ag }}" type="file" accept="image/png,image/jpeg" wire:model="ttdRohaniwan.{{ $ag }}" class="text-[13px] w-full">
                        @error("ttdRohaniwan.$ag") <p class="err">{{ $message }}</p> @enderror
                        @if ($format['rohaniwan'][$ag]['ttd'])<button type="button" wire:click="hapusTtd('rohaniwan:{{ $ag }}')" wire:confirm="Hapus tanda tangan rohaniwan {{ $ag }}?" class="text-[13px] underline text-muted min-h-[44px]">Hapus tanda tangan</button>@endif
                    </div>
                @endforeach
            </div>
        </section>

        <section data-panduan="sumpah-op" class="card p-5 space-y-3">
            <h2 class="font-head font-extrabold text-[18px]">Organisasi profesi (saksi kiri)</h2>
            <p class="text-[14px] text-muted">Ganti nama wakil, atau nama organisasinya bila berubah pada gelombang ini. Bila nama wakil diganti, tanda tangan lama dilepas dan perlu diunggah lagi.</p>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($op as $k => $o)
                    @php $ttd = $format['op'][$k]['ttd'] ?? null; @endphp
                    <div class="space-y-1" wire:key="o{{ $k }}">
                        <label for="os{{ $k }}" class="lbl">Singkatan</label>
                        <input id="os{{ $k }}" wire:model="op.{{ $k }}.singkatan" class="field min-h-[44px]">
                        @error("op.$k.singkatan") <p class="err">{{ $message }}</p> @enderror
                        <label for="on{{ $k }}" class="lbl">Nama organisasi</label>
                        <textarea id="on{{ $k }}" wire:model="op.{{ $k }}.nama" rows="2" class="field"></textarea>
                        @error("op.$k.nama") <p class="err">{{ $message }}</p> @enderror
                        <label for="w{{ $k }}" class="lbl">Nama wakil</label>
                        <input id="w{{ $k }}" wire:model="op.{{ $k }}.wakil" class="field min-h-[44px]">
                        <label for="wt{{ $k }}" class="block text-[13px] text-muted">Tanda tangan @if ($ttd)<span class="pill bg-teal-soft text-teal-ink">ada</span>@else<span class="pill bg-warn-bg text-warn-ink">belum ada</span>@endif</label>
                        <input id="wt{{ $k }}" type="file" accept="image/png,image/jpeg" wire:model="ttdOp.{{ $k }}" class="text-[13px] w-full">
                        @error("ttdOp.$k") <p class="err">{{ $message }}</p> @enderror
                        @if ($ttd)<button type="button" wire:click="hapusTtd('op:{{ $k }}')" wire:confirm="Hapus tanda tangan {{ $o['singkatan'] }}?" class="text-[13px] underline text-muted min-h-[44px]">Hapus tanda tangan</button>@endif
                    </div>
                @endforeach
            </div>
            <button type="button" wire:click="tambahOp" class="btn-outline btn-sm">Tambah organisasi</button>
            <details class="border-t border-line pt-3">
                <summary class="min-h-[44px] flex items-center font-head font-bold cursor-pointer">Organisasi dan nama profesi per program studi</summary>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[860px]">
                        <thead><tr><th>Program studi</th><th>Organisasi saksi</th><th>Judul naskah</th><th>Nama profesi</th></tr></thead>
                        <tbody>
                            @foreach ($namaProdi as $k => $n)
                                <tr wire:key="{{ $k }}">
                                    <td>{{ $n }}</td>
                                    <td><select aria-label="Organisasi saksi {{ $n }}" wire:model="prodi.{{ $k }}.op" class="field"><option value="">Tidak bersumpah</option>@foreach ($op as $ko => $o)<option value="{{ $ko }}">{{ $o['singkatan'] ?: 'Organisasi baru' }}</option>@endforeach</select></td>
                                    <td><input aria-label="Judul naskah {{ $n }}" wire:model="prodi.{{ $k }}.judul" class="field"></td>
                                    <td><input aria-label="Nama profesi {{ $n }}" wire:model="prodi.{{ $k }}.profesi" class="field"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-[13px] text-muted mt-2">Isian awal diambil dari Data Master. Setelah disimpan, perubahan di Data Master tidak mengubah gelombang ini.</p>
            </details>
        </section>

        @if ($sewisuda->isNotEmpty())
            <label class="card p-5 flex items-start gap-3 min-h-[44px]"><input type="checkbox" wire:model="samakan" class="w-5 h-5 mt-0.5 accent-teal">
                <span><b>Terapkan juga ke yudisium yang diwisuda bersama</b> ({{ \App\Support\Tanggal::indo($gelombang->tanggal_wisuda) }}): {{ $sewisuda->map->label()->implode(', ') }}.<br><span class="text-[14px] text-muted">Rohaniwan, organisasi profesi, dan tanda tangan disamakan. Tanggal sumpah dan nomor surat tetap masing-masing.</span></span></label>
        @endif

        <div class="flex gap-3"><button data-panduan="sumpah-simpan" class="btn-primary">Simpan format {{ $gelombang?->label() }}</button>
            <a href="{{ route('admin.sumpah') }}" wire:navigate class="btn-outline">Ke daftar alumni</a></div>
    </form>
</div>
