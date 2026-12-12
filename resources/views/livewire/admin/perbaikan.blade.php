<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <p class="text-[14px] font-semibold text-teal-ink">Admin Direktorat · Bagian Akademik</p>
        <h1 class="font-serif font-bold text-[30px] sm:text-[38px] leading-tight">Perbaikan ijazah</h1>
        <p class="text-body mt-1 max-w-[760px]">Perbaikan dibuat atas permohonan pemilik karena kesalahan penulisan muatan ijazah. Sesuai Pedoman Penatausahaan Ijazah 2025, ijazah perbaikan memakai Nomor Ijazah Nasional baru dan mencantumkan keterangan kesalahan serta hasil perbaikannya.</p>
    </div>

    <div class="grid lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-5 items-start">
        <form wire:submit="simpan" class="card p-4 sm:p-5 space-y-4" novalidate>
            <div>
                <label for="pbNim" class="lbl">NIM lulusan</label>
                <input id="pbNim" wire:model.live.debounce.500ms="nim" class="field" inputmode="numeric" placeholder="Ketik NIM" autocomplete="off">
                @if ($l)
                    <p class="text-[14px] mt-1"><a href="{{ route('admin.lulusan', $l) }}" class="font-semibold underline">{{ $l->nama }}</a> · {{ $l->prodi->nama_singkat }} · {{ $l->tahap->label() }}</p>
                    <p class="text-[14px] text-muted">PIN lama: {{ $l->pin ?: 'belum ada' }}</p>
                @elseif ($nim !== '')
                    <p class="err mt-2">NIM tidak ditemukan.</p>
                @else
                    <p class="text-[14px] text-muted mt-1">Data ijazah lama tampil setelah NIM ditemukan.</p>
                @endif
            </div>

            @if ($l && $alasan)
                <p class="err" role="alert">{{ $alasan }}</p>
            @elseif ($l)
                <div>
                    <label for="pbPin" class="lbl">Nomor Ijazah Nasional baru</label>
                    <input id="pbPin" wire:model="pinBaru" class="field" inputmode="numeric" maxlength="25" placeholder="{{ config('panada.kode_pt').$l->prodi->kode_prodi.$l->gelombang->tanggal_lulus->format('Y') }}…">
                    <p class="text-[14px] text-muted mt-1">21 digit dari PISN, diawali {{ config('panada.kode_pt') }} + kode prodi {{ $l->prodi->kode_prodi }}; wajib berbeda dari PIN lama.</p>
                    @error('pinBaru') <p class="err mt-2">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="pbDasar" class="lbl">Dasar permohonan</label>
                    <select id="pbDasar" wire:model="dasar" class="field">
                        @foreach (config('panada.perbaikan.dasar') as $d) <option>{{ $d }}</option> @endforeach
                    </select>
                    @error('dasar') <p class="err mt-2">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="lbl mb-0">Tertulis → Seharusnya</p>
                        <button type="button" wire:click="tambahBaris" class="btn-outline btn-sm">Tambah baris</button>
                    </div>
                    @error('baris') <p class="err">{{ $message }}</p> @enderror
                    @foreach ($baris as $i => $b)
                        <div wire:key="baris-{{ $i }}" class="rounded-xl border border-line p-3 space-y-2">
                            <div class="flex gap-2 items-end">
                                <div class="flex-1">
                                    <label for="pbK{{ $i }}" class="lbl text-[13px]">Jenis data</label>
                                    <select id="pbK{{ $i }}" wire:model.live="baris.{{ $i }}.komponen" class="field min-h-[44px]">
                                        @foreach ($komponen as $k => [$label]) <option value="{{ $k }}">{{ $label }}</option> @endforeach
                                    </select>
                                </div>
                                <button type="button" wire:click="hapusBaris({{ $i }})" class="btn-outline btn-sm" aria-label="Hapus baris {{ $i + 1 }}">Hapus</button>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2">
                                <div>
                                    <label for="pbT{{ $i }}" class="lbl text-[13px]">Tertulis</label>
                                    <input id="pbT{{ $i }}" wire:model.live.debounce.400ms="baris.{{ $i }}.tertulis" class="field min-h-[44px]">
                                    @error("baris.$i.tertulis") <p class="err mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="pbS{{ $i }}" class="lbl text-[13px]">Seharusnya</label>
                                    <input id="pbS{{ $i }}" wire:model.live.debounce.400ms="baris.{{ $i }}.seharusnya" class="field min-h-[44px]">
                                    @error("baris.$i.seharusnya") <p class="err mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            @if ($saran[$i] && $saran[$i] !== $b['seharusnya'])
                                <p class="text-[14px] text-warn-ink">"{{ $b['tertulis'] }}" tampaknya angka tanggal Excel = <b>{{ $saran[$i] }}</b>.
                                    <button type="button" wire:click="pakaiSaran({{ $i }})" class="underline font-semibold min-h-[44px]">Pakai</button></p>
                            @endif
                        </div>
                    @endforeach
                </div>
                <button class="btn-primary w-full" wire:loading.attr="disabled" wire:target="simpan">Simpan perbaikan</button>
            @endif
        </form>

        <div class="space-y-2">
            <p class="font-head font-bold text-[15px]">Pratinjau lembar perbaikan · A4 lanskap, format sesuai berkas pedoman</p>
            <div class="overflow-x-auto rounded-lg border border-line bg-white">
                <div class="min-w-[560px] aspect-[297/210] relative text-black p-[4.3%]">
                    <img src="{{ asset('img/logogram.png') }}" alt="" class="absolute opacity-5 pointer-events-none" style="left: 28.9%; top: 19.5%; width: 46.5%;">
                    <p class="text-right text-[11px]">Nomor Ijazah Nasional : {{ $pinBaru !== '' ? $pinBaru : '…' }}</p>
                    <table class="relative mx-auto border-collapse text-[13px]" style="width: 67.3%; margin-top: 20%;">
                        <thead><tr><th class="border border-zinc-500 bg-zinc-200 py-2 w-1/2">Tertulis</th><th class="border border-zinc-500 bg-zinc-200 py-2 w-1/2">Seharusnya</th></tr></thead>
                        <tbody>
                            @foreach ($baris as $b)
                                <tr><td class="border border-zinc-500 text-center py-2 h-9">{{ $b['tertulis'] }}</td><td class="border border-zinc-500 text-center py-2 h-9">{{ $b['seharusnya'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="text-[13px] text-muted">Lembar resmi dibuat dari berkas templat .docx (A4 lanskap, margin 12,7 mm, tabel 2 × 100 mm).
                {{ $caraPdf === 'mpdf' ? 'PDF dibuat dengan tata letak yang sama; untuk PDF identik pasang LibreOffice dan isi PANADA_SOFFICE.' : 'PDF dikonversi LibreOffice dari .docx.' }}</p>
        </div>
    </div>

    <section class="card p-5">
        <div class="flex flex-wrap items-center gap-3 mb-3">
            <h2 class="font-head font-extrabold text-[18px] flex-1">Daftar perbaikan ijazah</h2>
            <nav class="subnav flex gap-2" aria-label="Filter perbaikan">
                @foreach (['berjalan' => 'Berjalan · '.$jumlahBerjalan, 'selesai' => 'Diserahkan', 'semua' => 'Semua'] as $k => $label)
                    <a href="#" wire:click.prevent="$set('status', '{{ $k }}')" @if ($status === $k) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
        <div class="space-y-2.5">
            @forelse ($daftar as $p)
                <div wire:key="p{{ $p->id }}" class="rounded-xl border border-line p-4 flex flex-wrap items-center gap-3">
                    <div class="flex-[1_1_260px]">
                        <a href="{{ route('admin.lulusan', $p->lulusan) }}" class="font-head font-bold hover:underline">{{ $p->lulusan->nama }}</a>
                        <p class="text-[14px] text-muted">{{ $p->lulusan->nim }} · {{ $p->lulusan->prodi->nama_singkat }} · diajukan {{ \App\Support\Tanggal::indo($p->created_at) }} oleh {{ $p->pengaju->name }}</p>
                        <p class="text-[14px]">{{ collect($p->baris)->map(fn ($b) => ($komponen[$b['komponen']][0] ?? $b['komponen']).': '.$b['tertulis'].' → '.$b['seharusnya'])->implode(' · ') }}</p>
                    </div>
                    <span class="pill bg-cream">{{ $p->tahap->label() }}</span>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.perbaikan.lembar', [$p, 'pdf']) }}" target="_blank" class="btn-outline btn-sm">Lembar PDF</a>
                        <a href="{{ route('admin.perbaikan.lembar', [$p, 'docx']) }}" class="btn-outline btn-sm">Lembar .docx</a>
                        @if ($berikut = $p->tahap->berikutnya())
                            <button wire:click="naikTahap({{ $p->id }})" wire:confirm="Pindahkan perbaikan {{ $p->lulusan->nama }} ke tahap {{ $berikut->label() }}?" class="btn-primary btn-sm">→ {{ $berikut->label() }}</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-muted">Belum ada perbaikan di daftar ini.</p>
            @endforelse
        </div>
        <div class="mt-3">{{ $daftar->links() }}</div>
    </section>
</div>
