<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <p class="text-[14px] font-semibold text-teal-ink">Admin Direktorat · Bagian Akademik</p>
        <h1 class="font-serif font-bold text-[30px] sm:text-[38px] leading-tight">Pengaturan format sumprof</h1>
        <p class="text-body mt-1 max-w-[760px]">Isian naskah sumpah/janji profesi. Judul, isi ikrar, dan tata letak mengikuti naskah resmi; yang diatur di sini hanya nama dan tanda tangan penanda tangan, tanggal, serta nomor naskah.</p>
    </div>
    <x-tab-sumpah aktif="admin.sumpah.pengaturan" />
    @if (session('pesan')) <p class="ok" role="status">{{ session('pesan') }}</p> @endif

    <form wire:submit="simpan" class="space-y-5">
        <div class="grid lg:grid-cols-2 gap-5 items-start">
            <section class="card p-5 space-y-3">
                <h2 class="font-head font-extrabold text-[18px]">Pengambil sumpah (Direktur)</h2>
                <p class="text-[15px]"><b>{{ $direktur?->nama_gelar ?? 'Belum ada direktur aktif di Data Master' }}</b>@if ($direktur)<br><span class="text-muted">NIP. {{ preg_replace('/\D/', '', $direktur->nip) }} · nama & NIP diambil dari Data Master → Penanda tangan</span>@endif</p>
                <div class="space-y-1">
                    <label for="tDir" class="lbl">Tanda tangan direktur (hanya untuk naskah sumprof)
                        @if ($adaTtdDirektur)<span class="pill bg-teal-soft text-teal-ink">ada</span>@else<span class="pill bg-warn-bg text-warn-ink">belum ada</span>@endif</label>
                    <input id="tDir" type="file" accept="image/png,image/jpeg" wire:model="ttdDirektur" class="text-[14px] w-full">
                    @error('ttdDirektur') <p class="err">{{ $message }}</p> @enderror
                    @if ($adaTtdDirektur)<button type="button" wire:click="hapusTtd('direktur')" wire:confirm="Hapus tanda tangan direktur?" class="text-[13px] underline text-muted min-h-[44px]">Hapus tanda tangan</button>@endif
                </div>
            </section>

            <section class="card p-5 space-y-3">
                <h2 class="font-head font-extrabold text-[18px]">Tanggal & nomor naskah per gelombang</h2>
                <div><label for="pGel" class="lbl">Gelombang</label>
                    <select id="pGel" wire:model.live="gelombangId" class="field">@foreach ($semuaGelombang as $x)<option value="{{ $x->id }}">{{ $x->nama }} · yudisium {{ \App\Support\Tanggal::indo($x->tanggal_lulus) }}</option>@endforeach</select></div>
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

        <section class="card p-5 space-y-3">
            <h2 class="font-head font-extrabold text-[18px]">Rohaniwan (saksi kanan)</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($rohaniwan as $ag => $v)
                    <div class="space-y-1" wire:key="r{{ $ag }}">
                        <label for="r{{ $ag }}" class="lbl">Rohaniwan {{ $ag }}</label>
                        <input id="r{{ $ag }}" wire:model="rohaniwan.{{ $ag }}" class="field min-h-[44px]">
                        <label for="rt{{ $ag }}" class="block text-[13px] text-muted">Tanda tangan @if ($adaTtdRohaniwan[$ag])<span class="pill bg-teal-soft text-teal-ink">ada</span>@else<span class="pill bg-warn-bg text-warn-ink">belum ada</span>@endif</label>
                        <input id="rt{{ $ag }}" type="file" accept="image/png,image/jpeg" wire:model="ttdRohaniwan.{{ $ag }}" class="text-[13px] w-full">
                        @error("ttdRohaniwan.$ag") <p class="err">{{ $message }}</p> @enderror
                        @if ($adaTtdRohaniwan[$ag])<button type="button" wire:click="hapusTtd('rohaniwan:{{ $ag }}')" wire:confirm="Hapus tanda tangan rohaniwan {{ $ag }}?" class="text-[13px] underline text-muted min-h-[44px]">Hapus tanda tangan</button>@endif
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card p-5 space-y-3">
            <h2 class="font-head font-extrabold text-[18px]">Organisasi profesi (saksi kiri)</h2>
            <p class="text-[14px] text-muted">Organisasi profesi dan nama profesi setiap prodi diatur di Data Master → Program studi.</p>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($organisasi as $o)
                    <div class="space-y-1" wire:key="o{{ $o->id }}">
                        <label for="w{{ $o->id }}" class="lbl">{{ $o->singkatan }}</label>
                        <input id="w{{ $o->id }}" wire:model="wakilOp.{{ $o->id }}" class="field min-h-[44px]" placeholder="Nama wakil">
                        <label for="wt{{ $o->id }}" class="block text-[13px] text-muted">Tanda tangan @if ($o->ttd_path)<span class="pill bg-teal-soft text-teal-ink">ada</span>@else<span class="pill bg-warn-bg text-warn-ink">belum ada</span>@endif</label>
                        <input id="wt{{ $o->id }}" type="file" accept="image/png,image/jpeg" wire:model="ttdOp.{{ $o->id }}" class="text-[13px] w-full">
                        @error("ttdOp.{$o->id}") <p class="err">{{ $message }}</p> @enderror
                        @if ($o->ttd_path)<button type="button" wire:click="hapusTtd('op:{{ $o->id }}')" wire:confirm="Hapus tanda tangan {{ $o->singkatan }}?" class="text-[13px] underline text-muted min-h-[44px]">Hapus tanda tangan</button>@endif
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex gap-3"><button class="btn-primary">Simpan pengaturan</button>
            <a href="{{ route('admin.sumpah') }}" wire:navigate class="btn-outline">Ke daftar alumni</a></div>
    </form>
</div>
