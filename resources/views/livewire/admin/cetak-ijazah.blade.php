@php $bisaCetak = $aktif !== 'kurang'; $ulang = $aktif === 'sudah'; @endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Cetak ijazah</h1>
        <p class="text-body mt-1 max-w-[820px]">Semua lulusan yang verifikasinya sudah disetujui jurusan. PDF berukuran A4 lanskap (297 × 210 mm) dan hanya berisi isian ijazah dan garis pas foto 3 × 4, untuk dicetak di atas blanko. Di jendela cetak pilih kertas <b>A4</b>, skala <b>100%</b> (ukuran sebenarnya).</p>
        <p class="mt-2"><a data-panduan="cetak-uji" href="{{ route('admin.cetak.uji') }}" target="_blank" class="btn-outline btn-sm">Halaman uji posisi (kertas biasa)</a></p>
    </div>

    @if ($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif

    <div data-panduan="cetak-status" class="grid grid-cols-3 gap-2 sm:gap-3" role="group" aria-label="Status cetak">
        @foreach (\App\Livewire\Admin\CetakIjazah::STATUS as $k => $v)
            <button type="button" wire:key="st{{ $k }}" wire:click="$set('status', '{{ $k }}')" aria-pressed="{{ $aktif === $k ? 'true' : 'false' }}" @class(['card p-3 sm:p-4 text-left', 'ring-2 ring-teal' => $aktif === $k])>
                <span class="block font-head font-extrabold text-[24px]">{{ $jumlah[$k] }}</span><span class="block text-[14px] sm:text-[15px]">{{ $v }}</span>
            </button>
        @endforeach
    </div>

    <section data-panduan="cetak-saring" class="card p-5 grid sm:grid-cols-3 gap-3">
        <div><label for="ciGel" class="lbl">Gelombang</label>
            <select id="ciGel" wire:model.live="gelombangId" class="field"><option value="">Semua</option>@foreach ($semuaGelombang as $g)<option value="{{ $g->id }}">{{ $g->nama }} · {{ $g->ketTanggal() }}</option>@endforeach</select></div>
        <div><label for="ciProdi" class="lbl">Program studi</label>
            <select id="ciProdi" wire:model.live="prodi" class="field"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}">{{ $p->nama_singkat }}</option>@endforeach</select></div>
        <div><label for="ciCari" class="lbl">Cari nama atau NIM</label><input id="ciCari" wire:model.live.debounce.300ms="cari" class="field"></div>
    </section>

    <form method="POST" action="{{ route('admin.cetak-ijazah.cetak') }}" target="_blank" class="space-y-3"
          wire:key="ci-{{ $aktif }}-{{ md5($daftar->pluck('l.id')->implode(',')) }}"
          x-data="{ n: 0, hitung() { this.n = $el.closest('form').querySelectorAll('input[name=\'ids[]\']:checked').length } }" x-on:change="hitung()"
          x-on:submit="if (! confirm(n + ' ijazah akan {{ $ulang ? 'dicatat sebagai cetak ulang' : 'dicatat Tercetak' }}. Blanko sudah siap?')) { $event.preventDefault(); return } setTimeout(() => $wire.$refresh(), 4000)">
        @csrf
        @if ($ulang)<input type="hidden" name="ulang" value="1">@endif
        <div class="flex flex-wrap items-end gap-3">
            <p class="flex-[1_1_200px] text-[15px] self-center"><b>{{ $daftar->count() }}</b> lulusan @if ($bisaCetak)· <span x-text="n">0</span> dipilih @endif</p>
            @if ($bisaCetak)
                @if ($ulang)
                    <div><label for="ciAlasan" class="lbl">Alasan cetak ulang</label>
                        <select id="ciAlasan" name="alasan_ulang" class="field" required><option value="">Pilih…</option><option>Blanko rusak</option><option>Salah posisi</option><option>Salah data</option></select></div>
                @endif
                @if ($printer->isNotEmpty())
                    <div><label for="ciPrn" class="lbl">Printer</label>
                        <select id="ciPrn" name="printer_id" class="field"><option value="">Tanpa offset</option>@foreach ($printer as $p)<option value="{{ $p->id }}">{{ $p->nama }}</option>@endforeach</select></div>
                @endif
                <button data-panduan="cetak-tombol" class="btn-primary" disabled x-bind:disabled="n === 0 || n > {{ \App\Services\CetakIjazahService::MAKS }}">{{ $ulang ? 'Cetak ulang terpilih' : 'Cetak ijazah terpilih' }} (PDF)</button>
            @endif
        </div>

        <div class="card overflow-x-auto">
            <table class="tbl min-w-[900px]">
                <thead><tr>
                    @if ($bisaCetak)
                        <th class="w-12 no-sort"><label class="sr-only" for="ciSemua">Pilih semua</label>
                            <input data-panduan="cetak-pilih" id="ciSemua" type="checkbox" class="w-5 h-5 accent-teal" x-on:change="$el.closest('table').querySelectorAll('input[name=\'ids[]\']:not(:disabled)').forEach(c => c.checked = $event.target.checked)"></th>
                    @endif
                    <th class="w-12">No</th><th>Nama</th><th>NIM</th><th>Program studi</th><th>Nomor ijazah (PIN)</th>
                    <th>{{ $aktif === 'kurang' ? 'Yang belum lengkap' : ($ulang ? 'Terakhir dicetak' : 'Tahap') }}</th>
                </tr></thead>
                <tbody>
                    @forelse ($daftar as $b)
                        @php $l = $b['l']; @endphp
                        <tr wire:key="ci{{ $l->id }}">
                            @if ($bisaCetak)
                                <td><label class="sr-only" for="ci{{ $l->id }}">Pilih {{ $l->nama }}</label><input id="ci{{ $l->id }}" type="checkbox" name="ids[]" value="{{ $l->id }}" class="w-5 h-5 accent-teal" @disabled($b['alasan'] !== [])></td>
                            @endif
                            <td>{{ $loop->iteration }}</td>
                            <td class="font-semibold"><a href="{{ route('admin.lulusan', $l) }}" class="hover:underline">{{ $l->nama }}</a></td>
                            <td class="whitespace-nowrap">{{ $l->nim }}</td>
                            <td>{{ $l->prodi->nama_singkat }}</td>
                            <td class="whitespace-nowrap">{{ $l->pin ?: '–' }}</td>
                            <td>
                                @if ($aktif === 'siap') <span class="pill bg-teal-soft text-teal-ink">{{ $l->tahap->label() }}</span>
                                @else
                                    @if ($ulang){{ \App\Support\Tanggal::indo($l->cetak->max('dicetak_at')) }} · {{ $l->cetak->count() }}× · {{ $l->tahap->label() }}@endif
                                    @if ($b['alasan'])<span class="pill bg-warn-bg text-warn-ink">{{ implode(', ', $b['alasan']) }}</span>@endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">Tidak ada lulusan “{{ \App\Livewire\Admin\CetakIjazah::STATUS[$aktif] }}” pada pilihan ini.
                            @foreach (\App\Livewire\Admin\CetakIjazah::STATUS as $k => $v)
                                @if ($k !== $aktif && $jumlah[$k] > 0)<button type="button" wire:click="$set('status', '{{ $k }}')" class="underline font-semibold min-h-[44px] px-1">Lihat {{ $jumlah[$k] }} {{ mb_strtolower($v) }}</button>@endif
                            @endforeach</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bisaCetak)<p class="text-[13px] text-muted">Maksimal {{ \App\Services\CetakIjazahService::MAKS }} ijazah sekali cetak. Halaman PDF urut program studi lalu NIM, sama dengan urutan awal tabel. Bila tab PDF tertutup, muat ulang alamatnya (berlaku 12 jam) tanpa dihitung cetak ulang.</p>@endif
    </form>
</div>
