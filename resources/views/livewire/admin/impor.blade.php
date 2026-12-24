@php use App\Support\Tanggal; @endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 space-y-5">
    <div>
        <h1 class="h2">Impor data yudisium</h1>
        <p class="text-body mt-1">Template Excel PANADA (calon yudisium/wisuda atau lampiran SK) atau Excel ijazah per prodi format Gelombang 1. Baris bermasalah ditolak atau ditandai, tidak disimpan diam-diam.</p>
    </div>

    <section class="card p-5 space-y-2">
        <h2 class="font-head font-extrabold text-[18px]">Input calon yudisium / wisuda</h2>
        <ol class="list-decimal pl-5 text-[15px] text-body space-y-1">
            <li>Unduh template, isi sheet <b>Data</b> mulai baris 2 (kode prodi sudah sesuai jurusan Anda; petunjuk ada di sheet <b>Petunjuk</b>).</li>
            <li>Admin jurusan mengunggah lewat menu <a href="{{ route('admin.calon') }}" class="underline font-semibold">Calon Wisudawan</a>, lalu divalidasi admin direktorat. Halaman ini langsung menyimpan ke data lulusan.</li>
            <li>Perbaiki baris yang ditolak/ditandai lalu unggah ulang. NIM yang sama diperbarui, tidak digandakan.</li>
            <li>Bagian akademik memeriksa, lalu mengisi nomor SK dan tanggal di Data Master. Draft ijazah dibuka setelah itu.</li>
        </ol>
        <a href="{{ route('admin.impor.template') }}" class="btn-outline btn-sm">Unduh template calon (.xlsx)</a>
    </section>

    <form wire:submit="impor" class="card p-5 grid md:grid-cols-[1fr_1fr_auto] gap-4 items-end">
        <div>
            <label for="gel" class="lbl">Gelombang yudisium</label>
            <select id="gel" wire:model="gelombangId" class="field">
                <option value="">Pilih…</option>
                @foreach ($semuaGelombang as $g)<option value="{{ $g->id }}">{{ $g->nama }} · {{ $g->calon() ? $g->tanggal_lulus->year.', calon (SK belum terbit)' : 'lulus '.Tanggal::indo($g->tanggal_lulus) }}</option>@endforeach
            </select>
            @error('gelombangId') <p class="err mt-2">{{ $message }}</p> @enderror
            <p class="text-[13px] text-muted mt-1">Gelombang baru dibuat di <a class="underline" href="{{ route('admin.master') }}">Data Master</a>.</p>
        </div>
        <div>
            <label for="berkas" class="lbl">Berkas Excel (.xlsx)</label>
            <input id="berkas" type="file" wire:model="berkas" accept=".xlsx,.xls" class="field py-2.5">
            <div wire:loading wire:target="berkas" class="text-[13px] text-muted mt-1">Mengunggah…</div>
            @error('berkas') <p class="err mt-2">{{ $message }}</p> @enderror
            <p class="text-[13px] text-muted mt-1"><a class="underline" href="{{ route('admin.impor.template') }}">Unduh template impor</a></p>
        </div>
        <button class="btn-primary" wire:loading.attr="disabled" wire:target="impor,berkas">
            <span wire:loading.remove wire:target="impor">Impor</span><span wire:loading wire:target="impor">Memproses…</span>
        </button>
    </form>

    @if ($laporan)
        <section class="card p-5 space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-head font-bold text-[18px] flex-1">Laporan impor · {{ $laporan->nama_berkas }}</h2>
                <span class="text-[14px] text-muted">{{ $laporan->gelombang->nama }} · {{ $laporan->created_at->format('d/m/Y H.i') }} · format {{ $laporan->format }}</span>
            </div>
            @if ($laporan->galat_berkas)
                <p class="err">Seluruh berkas ditolak: {{ $laporan->galat_berkas }}</p>
            @endif
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @foreach ([['Baris dibaca', $laporan->jumlah_baris, ''], ['Masuk (baru)', $laporan->jumlah_masuk, ''], ['Diperbarui', $laporan->jumlah_diperbarui, ''], ['Ditandai', $laporan->jumlah_ditandai, 'warn'], ['Ditolak', $laporan->jumlah_ditolak, 'warn']] as [$lbl, $n, $g])
                    <div class="rounded-2xl p-4 {{ $g && $n ? 'bg-warn-bg text-warn-ink border border-warn-line' : 'bg-cream' }}"><div class="font-serif font-bold text-[30px] leading-none">{{ $n }}</div><div class="text-[14px] mt-1">{{ $lbl }}</div></div>
                @endforeach
            </div>
            @if ($laporan->baris_bermasalah)
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[640px]">
                        <thead><tr><th>Baris</th><th>NIM</th><th>Nama</th><th>Status</th><th>Alasan</th></tr></thead>
                        <tbody>
                        @foreach ($laporan->baris_bermasalah as $b)
                            <tr>
                                <td>{{ $b['baris'] }}</td><td>{{ $b['nim'] }}</td><td>{{ $b['nama'] }}</td>
                                <td><span class="pill {{ $b['status'] === 'ditolak' ? 'bg-warn-bg text-warn-ink border border-warn-line' : 'bg-cream' }}">{{ ucfirst($b['status']) }}</span></td>
                                <td>{{ implode('; ', $b['alasan']) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <a href="{{ route('admin.impor.unduh', $laporan) }}" class="btn-outline btn-sm">Unduh baris bermasalah (.xlsx)</a>
                <p class="text-[13px] text-muted">Baris "ditandai" tetap tersimpan; yang menyangkut data ijazah dibuka sebagai masalah sehingga tertahan dari Siap cetak sampai dikonfirmasi.</p>
            @endif
        </section>
    @endif

    @if ($riwayat->count() > 1)
        <section class="card p-5">
            <h2 class="font-head font-bold text-[18px] mb-3">Riwayat impor</h2>
            <div class="space-y-2">
                @foreach ($riwayat as $r)
                    <button wire:click="$set('lihat', {{ $r->id }})" class="w-full text-left rounded-xl border border-line px-4 py-3 hover:bg-cream {{ $laporan?->id === $r->id ? 'border-teal' : '' }}">
                        <span class="font-semibold">{{ $r->nama_berkas }}</span>
                        <span class="text-[14px] text-muted"> · {{ $r->gelombang->nama }} · {{ $r->created_at->format('d/m/Y H.i') }} · {{ $r->user?->name }} · masuk {{ $r->jumlah_masuk }}, ditolak {{ $r->jumlah_ditolak }}, ditandai {{ $r->jumlah_ditandai }}</span>
                    </button>
                @endforeach
            </div>
        </section>
    @endif
</div>
