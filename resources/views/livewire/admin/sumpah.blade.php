<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <p class="text-[14px] font-semibold text-teal-ink">Admin Direktorat · Bagian Akademik</p>
        <h1 class="font-serif font-bold text-[30px] sm:text-[38px] leading-tight">Sumpah profesi</h1>
        <p class="text-body mt-1 max-w-[760px]">Peserta diambil otomatis dari prodi peserta dan dikelompokkan per agama. Naskah sumpah/janji dicetak langsung sesuai format resmi (8,5 × 13 inci), satu halaman per peserta.</p>
    </div>

    @if (session('pesan')) <p class="ok" role="status">{{ session('pesan') }}</p> @endif

    <div class="grid lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-5 items-start">
        <div class="space-y-5">
            <section class="card p-5 space-y-2">
                <div class="flex items-center gap-3">
                    <h2 class="font-head font-extrabold text-[18px] flex-1">Acara</h2>
                    <button type="button" wire:click="baru" class="btn-outline btn-sm">Acara baru</button>
                </div>
                @forelse ($semuaAcara as $x)
                    <button type="button" wire:click="edit({{ $x->id }})" wire:key="a{{ $x->id }}"
                        class="w-full text-left rounded-xl border p-3 min-h-[44px] {{ $acaraId === $x->id ? 'border-teal bg-teal-soft' : 'border-line' }}">
                        <span class="font-head font-bold">{{ $x->nama }}</span><br>
                        <span class="text-[14px] text-muted">{{ \App\Support\Tanggal::indo($x->waktu) }} · {{ $x->peserta_count }} peserta · {{ $x->hadir_count }} hadir</span>
                    </button>
                @empty
                    <p class="text-muted">Belum ada acara.</p>
                @endforelse
            </section>

            <form wire:submit="simpan" class="card p-5 space-y-3">
                <h2 class="font-head font-extrabold text-[18px]">{{ $acaraId ? 'Ubah acara' : 'Acara baru' }}</h2>
                <div><label for="sNama" class="lbl">Nama acara</label><input id="sNama" wire:model="form.nama" class="field">@error('form.nama') <p class="err mt-1">{{ $message }}</p> @enderror</div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div><label for="sWaktu" class="lbl">Tanggal & jam</label><input id="sWaktu" type="datetime-local" wire:model="form.waktu" class="field">@error('form.waktu') <p class="err mt-1">{{ $message }}</p> @enderror</div>
                    <div><label for="sTahun" class="lbl">Tahun lulus peserta</label><input id="sTahun" type="number" wire:model="form.tahun_lulus" class="field">@error('form.tahun_lulus') <p class="err mt-1">{{ $message }}</p> @enderror</div>
                </div>
                <div><label for="sTempat" class="lbl">Tempat</label><input id="sTempat" wire:model="form.tempat" class="field">@error('form.tempat') <p class="err mt-1">{{ $message }}</p> @enderror</div>
                <div><label for="sPejabat" class="lbl">Pejabat pengambil sumpah</label><input id="sPejabat" wire:model="form.pejabat" class="field" placeholder="mis. Direktur Poltekkes Kemenkes Manado">@error('form.pejabat') <p class="err mt-1">{{ $message }}</p> @enderror</div>
                <fieldset>
                    <legend class="lbl">Prodi peserta</legend>
                    <div class="grid sm:grid-cols-2 gap-2">
                        @foreach ($semuaProdi as $p)
                            <label class="opt"><input type="checkbox" value="{{ $p->id }}" wire:model="form.prodi_ids" class="w-5 h-5 accent-teal"> {{ $p->nama_singkat }}@if ($p->wajib_sumpah) <span class="pill bg-teal-soft text-teal-ink">wajib sumpah</span>@endif</label>
                        @endforeach
                    </div>
                    @error('form.prodi_ids') <p class="err mt-1">{{ $message }}</p> @enderror
                </fieldset>
                <fieldset>
                    <legend class="lbl">Rohaniwan per agama (nama & tanda tangan di naskah)</legend>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach (\App\Services\SumpahService::AGAMA as $ag)
                            <div class="space-y-1" wire:key="ro{{ $ag }}">
                                <label for="r{{ $ag }}" class="text-[13px] font-semibold">{{ $ag }}</label>
                                <input id="r{{ $ag }}" wire:model="form.rohaniawan.{{ $ag }}" class="field min-h-[44px]">
                                <label for="rt{{ $ag }}" class="block text-[12px] text-muted">Tanda tangan {{ $ag }} @if ($acara?->rohaniawan_ttd[$ag] ?? null)<span class="pill bg-teal-soft text-teal-ink">ada</span>@endif</label>
                                <input id="rt{{ $ag }}" type="file" accept="image/png,image/jpeg" wire:model="ttdRohaniawan.{{ $ag }}" class="text-[13px] w-full">
                                @error("ttdRohaniawan.$ag") <p class="err">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="lbl">Nomor naskah per organisasi profesi</legend>
                    <p class="text-[13px] text-muted mb-2">Satu nomor untuk setiap organisasi profesi. Boleh dikosongkan.</p>
                    <div class="grid sm:grid-cols-2 gap-2">
                        @foreach ($organisasi as $o)
                            <div wire:key="no{{ $o->id }}"><label for="no{{ $o->id }}" class="text-[13px] font-semibold">{{ $o->singkatan }}</label><input id="no{{ $o->id }}" wire:model="form.nomor_naskah.{{ $o->singkatan }}" class="field min-h-[44px]" placeholder="mis. PP.07.02/F.XXX/…/2026"></div>
                        @endforeach
                    </div>
                </fieldset>
                <button class="btn-primary">Simpan & ambil peserta</button>
            </form>

            <section class="card p-5 space-y-3">
                <h2 class="font-head font-extrabold text-[18px]">Saksi organisasi profesi</h2>
                <p class="text-[14px] text-muted">Nama wakil dan tanda tangannya tampil di garis saksi kiri naskah, untuk semua acara. Profesi tiap prodi diatur di Data Master.</p>
                @foreach ($organisasi as $o)
                    <div class="rounded-xl border border-line p-3 space-y-2" wire:key="op{{ $o->id }}">
                        <p class="font-semibold">{{ $o->singkatan }} <span class="font-normal text-[13px] text-muted">· {{ $o->nama }}</span>
                            @if ($o->ttd_path)<span class="pill bg-teal-soft text-teal-ink">tanda tangan ada</span>@else<span class="pill bg-warn-bg text-warn-ink">tanpa tanda tangan</span>@endif</p>
                        <label for="wo{{ $o->id }}" class="sr-only">Nama wakil {{ $o->singkatan }}</label>
                        <input id="wo{{ $o->id }}" wire:model="wakilOp.{{ $o->id }}" class="field min-h-[44px]" placeholder="Nama wakil (ketua/perwakilan)">
                        <div class="flex flex-wrap gap-2 items-center">
                            <label for="to{{ $o->id }}" class="sr-only">Tanda tangan {{ $o->singkatan }}</label>
                            <input id="to{{ $o->id }}" type="file" accept="image/png,image/jpeg" wire:model="ttdOp.{{ $o->id }}" class="text-[13px] flex-1 min-w-0">
                            <button type="button" wire:click="simpanOp({{ $o->id }})" class="btn-outline btn-sm">Simpan</button>
                            @if ($o->ttd_path)<button type="button" wire:click="hapusTtdOp({{ $o->id }})" wire:confirm="Hapus tanda tangan {{ $o->singkatan }}?" class="text-[13px] underline text-muted min-h-[44px]">Hapus TTD</button>@endif
                        </div>
                        @error("ttdOp.{$o->id}") <p class="err">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </section>

            <section class="card p-5 space-y-3">
                <h2 class="font-head font-extrabold text-[18px]">Templat dokumen</h2>
                <p class="text-[14px] text-muted">Makro: ${ACARA}, ${TANGGAL}, ${WAKTU}, ${TEMPAT}, ${PEJABAT}, ${AGAMA}, ${ROHANIAWAN}, ${JUMLAH}; per peserta ${NAMA}, ${NIM}, ${PRODI}. Sertifikat: bungkus satu halaman dengan ${PESERTA} … ${/PESERTA} agar diulang untuk setiap peserta.</p>
                @foreach ($dokumen as $k => $d)
                    <div class="rounded-xl border border-line p-3 space-y-2" wire:key="t{{ $k }}">
                        <p class="font-semibold">{{ $d['label'] }} <span class="pill {{ $d['ada'] ? 'bg-teal-soft text-teal-ink' : 'bg-warn-bg text-warn-ink' }}">{{ $d['ada'] ? 'ada' : 'belum ada' }}</span></p>
                        <div class="flex flex-wrap gap-2 items-center">
                            <label for="tp{{ $k }}" class="sr-only">Unggah templat {{ $d['label'] }}</label>
                            <input id="tp{{ $k }}" type="file" accept=".docx" wire:model="templat.{{ $k }}" class="text-[14px] flex-1 min-w-0">
                            <button type="button" wire:click="unggahTemplat('{{ $k }}')" class="btn-outline btn-sm">Unggah</button>
                        </div>
                        @error("templat.$k") <p class="err">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </section>
        </div>

        <section class="card p-5 space-y-4">
            @if ($acara)
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-head font-extrabold text-[18px] flex-1">Peserta · {{ $kelompok->flatten()->count() }}</h2>
                    <a href="{{ route('admin.sumpah.naskah', $acara) }}" target="_blank" class="btn-primary btn-sm">Cetak semua naskah</a>
                    <a href="{{ route('admin.sumpah.dokumen', [$acara, 'daftar-hadir']) }}" target="_blank" class="btn-outline btn-sm">Daftar hadir (PDF)</a>
                    <a href="{{ route('admin.sumpah.dokumen', [$acara, 'kartu']) }}" target="_blank" class="btn-outline btn-sm">Kartu QR peserta</a>
                    @if ($dokumen['berita_acara']['ada']) <a href="{{ route('admin.sumpah.dokumen', [$acara, 'berita_acara']) }}" class="btn-outline btn-sm">Berita acara</a> @endif
                    @if ($dokumen['sertifikat']['ada']) <a href="{{ route('admin.sumpah.dokumen', [$acara, 'sertifikat']) }}" class="btn-outline btn-sm">Sertifikat</a> @endif
                </div>
                @if ($kendala->isNotEmpty())
                    <p class="text-[14px] bg-warn-bg text-warn-ink rounded-xl px-4 py-3" role="status">{{ $kendala->count() }} peserta belum bisa dicetak naskahnya; alasannya tertulis di baris masing-masing.</p>
                @endif
                <p class="text-[14px] text-muted">Pindai QR di kartu peserta dengan kamera HP petugas (sudah masuk) untuk mencatat kehadiran, atau centang manual di bawah.</p>
                @forelse ($kelompok as $agama => $peserta)
                    <div wire:key="g{{ $agama }}">
                        <div class="flex flex-wrap items-center gap-2 border-b border-line pb-2 mb-2">
                            <h3 class="font-head font-bold flex-1">{{ $agama }} · {{ $peserta->count() }} peserta @if ($acara->rohaniawan[$agama] ?? null)<span class="font-normal text-muted">· rohaniawan {{ $acara->rohaniawan[$agama] }}</span>@endif</h3>
                            @if ($agama !== 'Belum diisi')
                                <a href="{{ route('admin.sumpah.naskah', [$acara, 'agama' => $agama]) }}" target="_blank" class="btn-outline btn-sm">Naskah {{ $agama }}</a>
                            @endif
                        </div>
                        @foreach ($peserta as $p)
                            <div class="flex items-center gap-3 py-1.5 text-[14px]" wire:key="p{{ $p->id }}">
                                <label class="flex items-center gap-3 flex-1 min-h-[44px]">
                                    <input type="checkbox" class="w-5 h-5 accent-teal" @checked($p->hadir_at) wire:click="hadir({{ $p->id }}, {{ $p->hadir_at ? 'false' : 'true' }})">
                                    <span><b>{{ $p->lulusan->nama }}</b> <span class="text-muted">· {{ $p->lulusan->nim }} · {{ $p->lulusan->prodi->nama_singkat }}</span>@if ($p->hadir_at) <span class="text-teal-ink">· hadir {{ $p->hadir_at->format('H.i') }}</span>@endif
                                        @if ($kendala[$p->id] ?? null)<br><span class="text-warn-ink">Naskah: {{ $kendala[$p->id] }}</span>@endif</span>
                                </label>
                                @unless ($kendala[$p->id] ?? null)
                                    <a href="{{ route('admin.sumpah.naskah', [$acara, 'peserta' => $p->id]) }}" target="_blank" class="text-[13px] underline min-h-[44px] inline-flex items-center">Naskah</a>
                                @endunless
                                <button type="button" wire:click="keluarkan({{ $p->id }})" wire:confirm="Keluarkan {{ $p->lulusan->nama }} dari acara ini?" class="text-[13px] underline text-muted min-h-[44px]">Keluarkan</button>
                            </div>
                        @endforeach
                    </div>
                @empty
                    <p class="text-muted">Belum ada peserta. Periksa prodi peserta dan tahun lulus.</p>
                @endforelse
            @else
                <p class="text-muted">Pilih acara atau buat acara baru untuk melihat peserta.</p>
            @endif
        </section>
    </div>
</div>
