<x-layouts::panada title="QR Isi Tanda Terima" :petugas="true">
<section class="max-w-[1100px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div class="print:hidden space-y-2">
        <p><a href="{{ route('admin.tanda-terima') }}" class="text-[15px] underline">← Tanda terima</a></p>
        <h1 class="h2">QR isi tanda terima</h1>
        <p class="text-body max-w-[820px]">Setiap QR membuka halaman masuk lulusan dengan NIM terisi, lalu formulir tanda terima di HP lulusan. Lulusan mengisi penerima dan tanda tangan; petugas menyelesaikan di menu Tanda Terima (dokumen, waktu, tanda tangan petugas). Hanya lulusan berstatus <b>Siap diambil</b> yang tampil di sini.</p>
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div><label for="qrProdi" class="lbl">Program studi</label>
                <select id="qrProdi" name="prodi" class="field" onchange="this.form.submit()"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}" @selected($prodi === (string) $p->id)>{{ $p->nama_singkat }}</option>@endforeach</select></div>
            <button type="button" class="btn-primary" onclick="window.print()">Cetak lembar QR</button>
        </form>
    </div>

    <div class="card p-4 sm:p-5 grid grid-cols-[140px_1fr] gap-4 items-center break-inside-avoid">
        <img src="{{ \App\Support\Qr::dataUri(route('terima'), 140) }}" alt="QR umum loket tanda terima" class="w-[140px] h-[140px] bg-white rounded-lg p-1">
        <div>
            <p class="font-head font-bold text-[18px]">QR umum loket</p>
            <p class="text-body">Tempel di loket akademik. Lulusan memindai, masuk dengan NIM dan tanggal lahir, lalu mengisi tanda terima.</p>
            <p class="text-[14px] text-muted break-all mt-1">{{ route('terima') }}</p>
        </div>
    </div>

    <p class="text-[15px] print:hidden"><b>{{ $daftar->count() }}</b> lulusan siap diambil · {{ $daftar->filter(fn ($l) => $l->pengisianTandaTerima)->count() }} sudah mengisi dari HP</p>

    @if ($daftar->isEmpty())
        <p class="card p-5 text-muted">Belum ada lulusan berstatus Siap diambil{{ $prodi !== '' ? ' pada prodi ini' : '' }}.</p>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 print:grid-cols-4 gap-3">
            @foreach ($daftar as $l)
                <div class="card p-3 text-center space-y-1 break-inside-avoid">
                    <img src="{{ \App\Support\Qr::dataUri(route('terima', $l->nim), 130) }}" alt="QR {{ $l->nim }}" class="w-[130px] h-[130px] mx-auto bg-white rounded-lg p-1">
                    <p class="font-semibold leading-tight text-[14px]">{{ $l->nama }}</p>
                    <p class="text-[13px] text-muted">{{ $l->nim }} · {{ $l->prodi->nama_singkat }}</p>
                    @if ($l->pengisianTandaTerima)<p class="pill bg-teal-soft text-teal-ink print:hidden">Sudah isi</p>@endif
                </div>
            @endforeach
        </div>
    @endif
</section>
</x-layouts::panada>
