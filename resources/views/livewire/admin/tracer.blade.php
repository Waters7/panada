<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div class="flex flex-wrap items-end gap-4">
        <div class="flex-[1_1_320px]">
            <p class="text-[14px] font-semibold text-teal-ink">Admin Tracer</p>
            <h1 class="font-serif font-bold text-[30px] sm:text-[38px] leading-tight">Tracer study lulusan {{ $tahun }}</h1>
            <p class="text-body mt-1">{{ $impor ? 'Cakupan per '.\App\Support\Tanggal::indo($impor->cakupan_per).' · '.$impor->nama_berkas : 'Belum ada ekspor tracer yang diimpor.' }}</p>
            @if ($impor)<p class="text-[14px] text-muted">Diperbarui {{ \App\Support\Tanggal::indo($impor->created_at) }} pukul {{ $impor->created_at->format('H.i') }} WITA oleh {{ $impor->petugas->name }} · {{ number_format($impor->jumlah_baris, 0, ',', '.') }} baris</p>@endif
        </div>
        <div>
            <label for="trTahun" class="lbl text-[13px]">Tahun lulus</label>
            <select id="trTahun" wire:model.live="tahun" class="field min-h-[44px] w-auto pr-8">
                @foreach ($semuaTahun as $t) <option value="{{ $t }}">{{ $t }}</option> @endforeach
            </select>
        </div>
        @if ($semuaImpor->count() > 1)
            <div>
                <label for="trImpor" class="lbl text-[13px]">Cakupan</label>
                <select id="trImpor" wire:model.live="imporId" class="field min-h-[44px] w-auto pr-8">
                    <option value="">Terbaru</option>
                    @foreach ($semuaImpor as $i) <option value="{{ $i->id }}">{{ \App\Support\Tanggal::indo($i->cakupan_per) }}</option> @endforeach
                </select>
            </div>
        @endif
    </div>

    <nav class="subnav flex gap-2 overflow-x-auto pb-1" aria-label="Bagian tracer">
        @foreach (['rekap' => 'Rekap', 'belum' => 'Belum mengisi', 'konfirmasi' => 'Perlu konfirmasi'.($rekap['perlu_konfirmasi'] ? ' · '.$rekap['perlu_konfirmasi'] : ''), 'impor' => 'Impor'] as $k => $label)
            <a href="#" wire:click.prevent="$set('tab', '{{ $k }}')" @if ($tab === $k) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
        <a href="{{ route('admin.tracer.manual') }}" wire:navigate>Isi manual</a>
        <a href="{{ route('admin.tracer.kiriman') }}" wire:navigate>Kiriman tanpa login</a>
    </nav>

    @php $t = $rekap['total']; $pct = fn ($a, $b) => $b ? round($a / $b * 100).'%' : 'n.a.'; @endphp

    {{-- ================= REKAP ================= --}}
    @if ($tab === 'rekap')
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach ([['Lulusan', $t['jml'], null], ['Sudah mengisi', $t['isi_ya'], $pct($t['isi_ya'], $t['jml'])], ['Bekerja', $t['kerja_ya'], $pct($t['kerja_ya'], $t['jml'])], ['Lanjut studi', $t['lanjut_studi'], $pct($t['lanjut_studi'], $t['jml'])]] as [$label, $n, $p])
                <div class="card p-4"><div class="font-serif font-bold text-[32px] leading-none">{{ $n }}</div><div class="text-[14px] text-muted mt-1">{{ $label }}@if ($p) · {{ $p }}@endif</div></div>
            @endforeach
        </div>
        @if ($rekap['perlu_konfirmasi'] || $rekap['tak_cocok'])
            <p class="err">{{ $rekap['perlu_konfirmasi'] }} jawaban cocok lewat nama menunggu konfirmasi dan {{ $rekap['tak_cocok'] }} jawaban belum cocok dengan lulusan mana pun; keduanya belum dihitung.
                <a href="#" wire:click.prevent="$set('tab', 'konfirmasi')" class="underline font-semibold">Periksa</a></p>
        @endif

        <div class="grid lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] gap-5">
            <section class="card p-5">
                <h2 class="font-head font-extrabold text-[18px]">Pengisian per program studi</h2>
                <p class="text-[14px] text-muted mb-4">Total lulusan dan yang sudah mengisi tracer</p>
                <div class="space-y-2">
                    @foreach (collect($rekap['baris'])->where('jml', '>', 0) as $b)
                        <div class="grid grid-cols-[110px_1fr_64px] sm:grid-cols-[150px_1fr_72px] items-center gap-2 text-[14px]">
                            <span class="truncate" title="{{ $b['jurusan'] }} {{ $b['prodi'] }}">{{ $b['jurusan'] }} {{ $b['prodi'] }}</span>
                            <span class="h-5 rounded bg-teal/20 relative overflow-hidden"><span class="absolute inset-y-0 left-0 bg-teal rounded" style="width: {{ $b['jml'] ? $b['isi_ya'] / $b['jml'] * 100 : 0 }}%"></span></span>
                            <span class="text-right tabular-nums">{{ $b['isi_ya'] }}/{{ $b['jml'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
            <section class="card p-5">
                <h2 class="font-head font-extrabold text-[18px]">Tren antar-impor</h2>
                <p class="text-[14px] text-muted mb-4">Persentase lulusan {{ $tahun }} yang sudah mengisi</p>
                @forelse ($tren as $x)
                    <div class="grid grid-cols-[120px_1fr_48px] items-center gap-2 text-[14px] mb-2">
                        <span>{{ \App\Support\Tanggal::indo($x['impor']->cakupan_per) }}</span>
                        <span class="h-5 rounded bg-lime/30 relative overflow-hidden"><span class="absolute inset-y-0 left-0 bg-lime rounded" style="width: {{ $x['jml'] ? $x['isi'] / $x['jml'] * 100 : 0 }}%"></span></span>
                        <span class="text-right tabular-nums">{{ $pct($x['isi'], $x['jml']) }}</span>
                    </div>
                @empty
                    <p class="text-muted">Belum ada impor.</p>
                @endforelse
            </section>
        </div>

        <section class="card p-5">
            <div class="flex flex-wrap items-center gap-3 mb-3">
                <h2 class="font-head font-extrabold text-[18px] flex-1">Rekapan hasil tracer study · lulusan {{ $tahun }}</h2>
                <button type="button" wire:click="unduh" wire:loading.attr="disabled" wire:target="unduh" class="btn-primary btn-sm">
                    <span wire:loading.remove wire:target="unduh">Unduh Rekap (.xlsx)</span><span wire:loading wire:target="unduh">Menyiapkan…</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1180px] text-[13px] border-collapse text-center">
                    <thead class="bg-cream">
                        <tr>
                            <th rowspan="2" class="border border-line p-2">Jurusan</th><th rowspan="2" class="border border-line p-2">Prodi</th><th rowspan="2" class="border border-line p-2">Jml lulusan</th>
                            <th colspan="2" class="border border-line p-2">Mengisi tracer</th><th colspan="2" class="border border-line p-2">Bekerja</th><th colspan="2" class="border border-line p-2">Bekerja di fasyankes</th>
                            <th colspan="4" class="border border-line p-2">Masa tunggu (fasyankes)</th><th rowspan="2" class="border border-line p-2">Luar negeri</th><th rowspan="2" class="border border-line p-2">Lanjut studi</th>
                            <th rowspan="2" class="border border-line p-2">Pengisi baru{{ $sebelum ? ' sejak '.$sebelum->cakupan_per->format('d/m/Y') : '' }}</th><th rowspan="2" class="border border-line p-2">Data per</th>
                        </tr>
                        <tr>
                            @foreach (['Ya', 'Tidak', 'Ya', 'Tidak', 'Ya', 'Tidak', '< 3 bln', '3–6 bln', '7–12 bln', '> 1 thn'] as $h) <th class="border border-line p-1.5 font-semibold">{{ $h }}</th> @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap['baris'] as $b)
                            <tr class="{{ $b['jml'] ? '' : 'text-muted' }}">
                                <td class="border border-line p-1.5 text-left">{{ $b['jurusan'] }}</td><td class="border border-line p-1.5 text-left">{{ $b['prodi'] }}</td>
                                @foreach (['jml', 'isi_ya', 'isi_tidak', 'kerja_ya', 'kerja_tidak', 'fasy_ya', 'fasy_tidak', 'tunggu_lt3', 'tunggu_3_6', 'tunggu_7_12', 'tunggu_gt12', 'luar_negeri', 'lanjut_studi'] as $k)
                                    <td class="border border-line p-1.5 tabular-nums">{{ $b[$k] }}</td>
                                @endforeach
                                @php $baru = $isiLama ? $b['isi_ya'] - ($isiLama[$b['jurusan'].'|'.$b['prodi']] ?? 0) : null; @endphp
                                <td class="border border-line p-1.5 tabular-nums {{ $baru ? 'font-semibold text-teal-ink' : '' }}">{{ $baru === null ? '–' : ($baru > 0 ? '+'.$baru : $baru) }}</td>
                                <td class="border border-line p-1.5 whitespace-nowrap">{{ $impor ? $impor->cakupan_per->format('d/m/Y') : '–' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="font-semibold">
                        <tr>
                            <td colspan="2" class="border border-line p-1.5 text-left">Rekap hasil</td>
                            @foreach (['jml', 'isi_ya', 'isi_tidak', 'kerja_ya', 'kerja_tidak', 'fasy_ya', 'fasy_tidak', 'tunggu_lt3', 'tunggu_3_6', 'tunggu_7_12', 'tunggu_gt12', 'luar_negeri', 'lanjut_studi'] as $k)
                                <td class="border border-line p-1.5 tabular-nums">{{ $t[$k] }}</td>
                            @endforeach
                            @php $baru = $isiLama ? $t['isi_ya'] - $isiLama->sum() : null; @endphp
                            <td class="border border-line p-1.5 tabular-nums">{{ $baru === null ? '–' : ($baru > 0 ? '+'.$baru : $baru) }}</td>
                            <td class="border border-line p-1.5 whitespace-nowrap">{{ $impor ? $impor->cakupan_per->format('d/m/Y') : '–' }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="border border-line p-1.5 text-left">Persentase thd. lulusan</td>
                            @foreach (['isi_ya', 'isi_tidak', 'kerja_ya', 'kerja_tidak', 'fasy_ya', 'fasy_tidak', 'tunggu_lt3', 'tunggu_3_6', 'tunggu_7_12', 'tunggu_gt12', 'luar_negeri', 'lanjut_studi'] as $k)
                                <td class="border border-line p-1.5 tabular-nums">{{ $pct($t[$k], $t['jml']) }}</td>
                            @endforeach
                            <td colspan="2" class="border border-line p-1.5"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <ul class="mt-4 space-y-1 text-[14px] text-body list-disc pl-5">
                @foreach ($rekap['catatan'] as $c) <li>{{ $c }}</li> @endforeach
            </ul>
        </section>
    @endif

    {{-- ================= BELUM MENGISI ================= --}}
    @if ($tab === 'belum')
        <section class="card p-5 space-y-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="font-head font-extrabold text-[18px] flex-1">Belum mengisi · {{ $belum->count() }} lulusan</h2>
                    @if ($belum->isNotEmpty())
                        <button type="button" wire:click="unduhBelum" wire:loading.attr="disabled" wire:target="unduhBelum" class="btn-primary btn-sm">
                            <span wire:loading.remove wire:target="unduhBelum">Unduh Excel{{ $prodiId || $kontak !== '' || trim($cari) !== '' ? ' (sesuai saringan)' : '' }}</span><span wire:loading wire:target="unduhBelum">Menyiapkan…</span>
                        </button>
                    @endif
                </div>
                <p class="text-[14px] text-muted">Kontak dari verifikasi draft (lebih baru) atau dari akun tracer. Tombol WA membuka WhatsApp ke nomor lulusan dengan pesan ajakan terisi. Klik judul kolom untuk mengurutkan.</p>
            </div>
            <div class="grid sm:grid-cols-3 gap-3">
                <div><label for="trCari" class="lbl text-[13px]">Cari nama atau NIM</label><input id="trCari" wire:model.live.debounce.300ms="cari" class="field min-h-[44px]"></div>
                <div>
                    <label for="trProdi" class="lbl text-[13px]">Program studi</label>
                    <select id="trProdi" wire:model.live="prodiId" class="field min-h-[44px]">
                        <option value="">Semua</option>
                        @foreach ($semuaProdi as $p) <option value="{{ $p->id }}">{{ $p->nama_singkat }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label for="trKontak" class="lbl text-[13px]">Kontak</label>
                    <select id="trKontak" wire:model.live="kontak" class="field min-h-[44px]">
                        <option value="">Semua</option><option value="wa">Ada nomor HP</option><option value="email">Ada email</option><option value="tanpa">Tanpa kontak</option>
                    </select>
                </div>
            </div>
            @if ($kirimMassal)
                <div class="flex flex-wrap gap-3">
                    <button type="button" wire:click="kirimMassal('email')" wire:confirm="Antrekan email pengingat ke {{ $belum->where('email_valid', true)->count() }} lulusan?" class="btn-primary min-h-[44px]">Kirim email massal</button>
                    <button type="button" wire:click="kirimMassal('wa')" @if (! $gateway) disabled title="Gateway WA belum diatur" @endif wire:confirm="Kirim WA lewat gateway ke {{ $belum->where('wa_valid', true)->count() }} lulusan (jeda {{ config('panada.wa.jeda_detik') }} detik per pesan)?" class="btn-outline min-h-[44px]">Kirim WA massal</button>
                </div>
            @endif
            <div class="overflow-x-auto">
                <table class="tbl min-w-[900px]">
                    <thead><tr><th class="w-12">No</th><th>Nama</th><th>Program studi</th><th>Email</th><th>No. handphone</th><th class="no-sort">WhatsApp</th><th class="no-sort">Isi manual</th></tr></thead>
                    <tbody>
                        @forelse ($belum as $x)
                            @php $l = $x['lulusan']; @endphp
                            <tr wire:key="b{{ $l->id }}">
                                <td>{{ $loop->iteration }}</td>
                                <td><span class="font-semibold">{{ $l->nama }}</span><br><span class="text-[13px] text-muted">{{ $l->nim }}</span></td>
                                <td>{{ $l->prodi->nama_singkat }}</td>
                                <td class="whitespace-nowrap">@if ($x['email'])<a href="mailto:{{ $x['email'] }}" class="hover:underline">{{ $x['email'] }}</a>@else – @endif @if ($x['email'] && ! $x['email_valid'])<br><span class="pill bg-cream text-warn-ink">perlu diperbarui</span>@endif</td>
                                <td class="whitespace-nowrap">{{ $x['wa'] ?: '–' }}@if ($x['wa'] && ! $x['wa_valid'])<br><span class="pill bg-cream text-warn-ink">perlu diperbarui</span>@endif</td>
                                <td>
                                    @if ($x['tautan'])
                                        <a href="{{ $x['tautan'] }}" target="_blank" rel="noopener" wire:click="catatWa({{ $l->id }})" class="btn-primary btn-sm" aria-label="Hubungi {{ $l->nama }} lewat WhatsApp">WA</a>
                                    @else <span class="text-muted">–</span> @endif
                                </td>
                                <td><a href="{{ route('admin.tracer.manual', ['lulusan' => $l->id]) }}" wire:navigate class="btn-outline btn-sm" aria-label="Isi tracer manual untuk {{ $l->nama }}">Isi</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-muted">Tidak ada lulusan pada pilihan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <form wire:submit="simpanTemplat" class="card p-5 space-y-3">
            <h2 class="font-head font-extrabold text-[18px]">Templat pesan</h2>
            <p class="text-[14px] text-muted">Penanda: {nama}, {nim}, {prodi}, {tautan} (tautan kuesioner: {{ config('panada.tracer.url_kuesioner') }}).</p>
            <div><label for="tpWa" class="lbl">Pesan WA</label><textarea id="tpWa" wire:model="templat.wa" rows="4" class="field"></textarea>@error('templat.wa') <p class="err mt-1">{{ $message }}</p> @enderror</div>
            <div><label for="tpSubjek" class="lbl">Subjek email</label><input id="tpSubjek" wire:model="templat.email_subjek" class="field">@error('templat.email_subjek') <p class="err mt-1">{{ $message }}</p> @enderror</div>
            <div><label for="tpEmail" class="lbl">Isi email</label><textarea id="tpEmail" wire:model="templat.email" rows="7" class="field"></textarea>@error('templat.email') <p class="err mt-1">{{ $message }}</p> @enderror</div>
            <button class="btn-primary">Simpan templat</button>
        </form>
    @endif

    {{-- ================= KONFIRMASI ================= --}}
    @if ($tab === 'konfirmasi')
        <section class="card p-5 space-y-3">
            <h2 class="font-head font-extrabold text-[18px]">Cocok lewat nama + prodi + tahun</h2>
            <p class="text-[14px] text-muted">NIM di akun tracer tidak ditemukan, tetapi nama, prodi, dan tahun lulus sama. Belum dihitung sampai dikonfirmasi.</p>
            @forelse ($antre ?? [] as $kunci => $isi)
                <h3 wire:key="ka{{ $kunci }}" class="font-semibold pt-1">{{ $kunci === 'lain' ? 'NIM tidak sesuai format' : 'Angkatan '.$kunci }} · {{ $isi->count() }}</h3>
                @foreach ($isi as $j)
                <div wire:key="k{{ $j->id }}" class="rounded-xl border border-line p-4 flex flex-wrap items-center gap-3">
                    <div class="flex-[1_1_280px] text-[14px]">
                        <p><span class="text-muted">Tracer:</span> <b>{{ $j->nama_mentah }}</b> · NIM {{ $j->nim_mentah ?: '–' }} · {{ $j->prodi_mentah }} · lulus {{ $j->tanggal_lulus ? \App\Support\Tanggal::indo($j->tanggal_lulus) : '–' }}</p>
                        <p><span class="text-muted">Lulusan:</span> <b>{{ $j->lulusan->nama }}</b> · NIM {{ $j->lulusan->nim }} · {{ $j->lulusan->prodi->nama_singkat }} · lulus {{ \App\Support\Tanggal::indo($j->lulusan->gelombang->tanggal_lulus) }}</p>
                    </div>
                    <button wire:click="konfirmasi({{ $j->id }}, true)" class="btn-primary btn-sm">Benar, orang yang sama</button>
                    <button wire:click="konfirmasi({{ $j->id }}, false)" class="btn-outline btn-sm">Bukan</button>
                </div>
                @endforeach
            @empty
                <p class="text-muted">Tidak ada yang menunggu konfirmasi.</p>
            @endforelse
        </section>

        <section class="card p-5 space-y-3">
            <h2 class="font-head font-extrabold text-[18px]">Jawaban belum cocok · {{ collect($takCocok ?? [])->flatten(1)->count() }}</h2>
            <p class="text-[14px] text-muted">Dikelompokkan per tahun angkatan (digit ke-8 dan 9 NIM di akun tracer). Buka satu angkatan, lalu isi NIM yang benar bila Anda mengenali lulusannya. Jawaban lulusan tahun lain biasanya memang tidak cocok dengan SK tahun ini.</p>
            @forelse ($takCocok ?? [] as $kunci => $isi)
                @php
                    $buka = $angkatan === (string) $kunci;
                    $thnLulus = $isi->map(fn ($j) => $j->tanggal_lulus?->year)->filter()->unique()->sort()->implode(', ');
                @endphp
                <div wire:key="g{{ $kunci }}" class="rounded-xl border border-line overflow-hidden">
                    <button type="button" wire:click="bukaAngkatan('{{ $kunci }}')" aria-expanded="{{ $buka ? 'true' : 'false' }}" class="w-full min-h-[52px] px-4 py-2 flex flex-wrap items-center gap-x-3 text-left {{ $buka ? 'bg-cream' : 'hover:bg-cream' }}">
                        <span class="font-semibold flex-1">{{ $kunci === 'lain' ? 'NIM tidak sesuai format' : 'Angkatan '.$kunci }}</span>
                        @if ($thnLulus) <span class="text-[13px] text-muted">lulus {{ $thnLulus }}</span> @endif
                        <span class="tabular-nums">{{ $isi->count() }} jawaban</span>
                        <span aria-hidden="true">{{ $buka ? '−' : '+' }}</span>
                    </button>
                    @if ($buka)
                        <div class="p-3 space-y-3 border-t border-line">
                            @foreach ($isi as $j)
                                <div wire:key="t{{ $j->id }}" class="rounded-xl border border-line p-4 flex flex-wrap items-end gap-3">
                                    <p class="flex-[1_1_280px] text-[14px]"><b>{{ $j->nama_mentah }}</b> · NIM {{ $j->nim_mentah ?: '–' }} · {{ $j->prodi_mentah }}</p>
                                    <div>
                                        <label for="nm{{ $j->id }}" class="lbl text-[13px]">NIM lulusan</label>
                                        <input id="nm{{ $j->id }}" wire:model="nimManual.{{ $j->id }}" inputmode="numeric" class="field min-h-[44px] w-[200px]">
                                        @error("nimManual.$j->id") <p class="err mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <button wire:click="cocokkanManual({{ $j->id }})" class="btn-outline min-h-[44px]">Cocokkan</button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-muted">Semua jawaban sudah cocok dengan lulusan.</p>
            @endforelse
        </section>
    @endif

    {{-- ================= IMPOR ================= --}}
    @if ($tab === 'impor')
        <form wire:submit="unggah" class="card p-5 space-y-4 max-w-[640px]">
            <h2 class="font-head font-extrabold text-[18px]">Impor ekspor tracer</h2>
            <p class="text-[14px] text-muted">Unggah berkas ekspor dari aplikasi tracer Kemenkes (mis. <i>Tracer_Poltekkes__09-12-2026.xls</i>). Semua kolom disimpan; NIK dan tanggal lahir dienkripsi.</p>
            <div>
                <label for="trBerkas" class="lbl">Berkas ekspor (.xls)</label>
                <input id="trBerkas" type="file" wire:model="berkas" accept=".xls,.htm,.html" class="field">
                <div wire:loading wire:target="berkas" class="text-[14px] text-muted mt-1">Mengunggah…</div>
                @error('berkas') <p class="err mt-2">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="trCakupan" class="lbl">Cakupan per (tanggal ekspor)</label>
                <input id="trCakupan" type="date" wire:model="cakupan" class="field">
                <p class="text-[14px] text-muted mt-1">Kosongkan bila tanggal ada di nama berkas (dd-mm-yyyy).</p>
                @error('cakupan') <p class="err mt-2">{{ $message }}</p> @enderror
            </div>
            <button class="btn-primary" wire:loading.attr="disabled" wire:target="unggah,berkas">Impor</button>
        </form>

        <section class="card p-5">
            <h2 class="font-head font-extrabold text-[18px] mb-3">Riwayat impor</h2>
            @forelse ($semuaImpor as $i)
                <div class="py-2 border-b border-line text-[14px] flex flex-wrap gap-x-4">
                    <span class="font-semibold">{{ \App\Support\Tanggal::indo($i->cakupan_per) }}</span>
                    <span>{{ $i->nama_berkas }}</span>
                    <span class="text-muted">{{ $i->jumlah_baris }} baris · {{ $i->petugas->name }} · {{ $i->created_at->format('d/m/Y H:i') }}</span>
                </div>
            @empty
                <p class="text-muted">Belum ada impor.</p>
            @endforelse
        </section>
    @endif
</div>
