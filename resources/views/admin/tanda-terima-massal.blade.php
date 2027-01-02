@php
    use App\Support\Tanggal;
    $tt = config('panada.tanda_terima');
@endphp
<x-layouts::panada title="Tanda Terima Wisuda Massal" :petugas="true">
<section class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <p class="text-[14px] text-muted"><a href="{{ route('admin.tanda-terima') }}" class="underline">Tanda Terima</a> · ijazah yang diberikan saat wisuda</p>
        <h1 class="font-serif font-bold text-[32px] sm:text-[38px]">Tanda terima wisuda massal</h1>
        <p class="text-body max-w-[820px]">Catat sekaligus ijazah yang sudah diserahkan saat wisuda menjadi <b>Diterima</b>. Wajib: daftar terima wisuda yang ditandatangani lulusan, tanggal & jam diterima, dan tanda tangan petugas. Hanya ijazah berstatus <b>Siap diambil</b> (sudah ada PIN dan tercetak) yang bisa dipilih.</p>
    </div>
    @if (session('pesan')) <p class="ok" role="status">{{ session('pesan') }}</p> @endif

    <form data-panduan="massal-saring" method="GET" class="card p-4 flex flex-wrap gap-3 items-end">
        <div><label for="mGel" class="lbl text-[13px]">Gelombang</label>
            <select id="mGel" name="gel" class="field min-h-[44px] w-auto pr-8" onchange="this.form.submit()">@foreach ($semuaGelombang as $g)<option value="{{ $g->id }}" @selected($gel?->id === $g->id)>{{ $g->nama }} · {{ $g->tanggal_wisuda ? 'wisuda '.Tanggal::indo($g->tanggal_wisuda) : $g->tanggal_lulus->year.', wisuda belum dijadwalkan' }}</option>@endforeach</select></div>
        <div><label for="mProdi" class="lbl text-[13px]">Program studi</label>
            <select id="mProdi" name="prodi" class="field min-h-[44px] w-auto pr-8" onchange="this.form.submit()"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}" @selected($prodi === $p->id)>{{ $p->nama_singkat }}</option>@endforeach</select></div>
        <p class="text-[15px] ml-auto"><b>{{ $bisa->count() }}</b> siap dicatat · <b>{{ $tidak->count() }}</b> belum bisa · <b>{{ $sudah }}</b> sudah diterima</p>
    </form>

    @if ($errors->any())<div class="err" role="alert">Periksa isian bertanda merah di bawah.</div>@endif

    @if ($bisa->isNotEmpty())
    <form method="POST" action="{{ route('admin.tanda-terima.massal.simpan') }}" enctype="multipart/form-data" class="space-y-5"
          x-data="{ n: {{ $bisa->count() }}, hitung() { this.n = $el.querySelectorAll('input[name=\'ids[]\']:checked').length } }" x-on:change="hitung()">
        @csrf
        <input type="hidden" name="gelombang_id" value="{{ $gel->id }}">
        <div data-panduan="massal-daftar" class="card overflow-x-auto">
            <table class="tbl min-w-[760px]">
                <thead><tr>
                    <th class="w-12 no-sort"><label class="sr-only" for="mSemua">Pilih semua</label><input id="mSemua" type="checkbox" checked class="w-5 h-5 accent-teal" x-on:change="$el.closest('table').querySelectorAll('input[name=\'ids[]\']').forEach(c => c.checked = $event.target.checked)"></th>
                    <th>Nama</th><th>NIM</th><th>Program studi</th><th>Tahap</th>
                </tr></thead>
                <tbody>
                    @foreach ($bisa as $l)
                        <tr>
                            <td><label class="sr-only" for="m{{ $l->id }}">Pilih {{ $l->nama }}</label><input id="m{{ $l->id }}" type="checkbox" name="ids[]" value="{{ $l->id }}" class="w-5 h-5 accent-teal" @checked(! old('ids') || in_array($l->id, old('ids', [])))></td>
                            <td class="font-semibold">{{ $l->nama }}</td><td>{{ $l->nim }}</td><td>{{ $l->prodi->nama_singkat }}</td>
                            <td><span class="pill bg-teal-soft text-teal-ink">{{ $l->tahap->label() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @error('ids') <p class="err">{{ $message }}</p> @enderror

        <div class="grid lg:grid-cols-2 gap-5 items-start">
            <div data-panduan="massal-bukti" class="card p-5 space-y-4">
                <div><label for="acara" class="lbl">Acara wisuda</label>
                    <input id="acara" name="acara_wisuda" class="field" value="{{ old('acara_wisuda', 'Wisuda '.$gel->nama.' Poltekkes Kemenkes Manado '.Tanggal::indo($gel->tanggal_wisuda)) }}">
                    @error('acara_wisuda') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label for="tgl" class="lbl">Tanggal diterima</label><input id="tgl" type="date" name="tanggal" class="field" value="{{ old('tanggal', $gel->tanggal_wisuda?->format('Y-m-d')) }}">
                        @error('tanggal') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                    <div><label for="jam" class="lbl">Jam diterima</label><input id="jam" type="time" name="jam" class="field" value="{{ old('jam') }}">
                        @error('jam') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                </div>
                <div><label for="bukti" class="lbl">Daftar terima wisuda bertanda tangan lulusan (PDF/JPG/PNG, maks. 20 MB)</label>
                    <input id="bukti" type="file" name="bukti_wisuda" accept="application/pdf,image/jpeg,image/png" class="field py-2.5">
                    @error('bukti_wisuda') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                <fieldset><legend class="lbl">Dokumen yang diterima</legend>
                    @foreach ($tt['dokumen'] as $k => $label)
                        <label class="flex gap-3 items-center min-h-[44px]"><input type="checkbox" name="dokumen[]" value="{{ $k }}" class="w-5 h-5 accent-teal" @checked(in_array($k, old('dokumen', ['ijazah', 'transkrip']), true))>{{ $label }}</label>
                    @endforeach
                    @error('dokumen') <p class="err mt-2">{{ $message }}</p> @enderror</fieldset>
                <label class="flex gap-3 items-center min-h-[44px]"><input type="checkbox" name="kirim_email" value="1" class="w-5 h-5 accent-teal" @checked(old('kirim_email'))>Kirim email tanda terima ke lulusan yang emailnya tercatat</label>
            </div>
            <div data-panduan="massal-catat" class="card p-5 space-y-3" x-data="padTtd('ttd_petugas', null)">
                <div class="flex justify-between items-center">
                    <span class="lbl mb-0" id="lbl-ttd-petugas">Tanda tangan petugas (dipakai untuk semua tanda terima ini)</span>
                    <button type="button" class="text-[14px] font-semibold underline min-h-[44px] px-2" x-on:click="ulangi()">Ulangi</button>
                </div>
                <canvas x-ref="kanvas" class="sig" aria-labelledby="lbl-ttd-petugas"></canvas>
                <input type="hidden" name="ttd_petugas" x-ref="isian">
                @error('ttd_petugas') <p class="err mt-2">{{ $message }}</p> @enderror
                <button class="btn-primary w-full min-h-[52px]" x-bind:disabled="n === 0">Catat <span x-text="n"></span> ijazah sebagai Diterima</button>
            </div>
        </div>
    </form>
    @endif

    @if ($tidak->isNotEmpty())
        <section class="space-y-2">
            <h2 class="font-head font-extrabold text-[20px]">Belum bisa dicatat ({{ $tidak->count() }})</h2>
            <p class="text-body text-[15px]">Termasuk ijazah yang belum ada PIN; lengkapi PIN lalu cetak di Status Ijazah.</p>
            <div class="card overflow-x-auto">
                <table class="tbl min-w-[760px]">
                    <thead><tr><th>Nama</th><th>NIM</th><th>Program studi</th><th>PIN</th><th>Alasan</th></tr></thead>
                    <tbody>
                        @foreach ($tidak as $l)
                            <tr class="bg-warn-bg"><td class="font-semibold">{{ $l->nama }}</td><td>{{ $l->nim }}</td><td>{{ $l->prodi->nama_singkat }}</td>
                                <td>{{ $l->pin_hash ? 'Ada' : 'Belum ada' }}</td><td class="text-warn-ink text-[14px]">{{ $alasan[$l->id] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</section>
</x-layouts::panada>
