<x-layouts::panada title="Isi Tanda Terima">
<section class="max-w-[720px] mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-5">
    <div>
        <p class="text-[14px] text-muted">{{ $l->nama }} · NIM {{ $l->nim }} · {{ $l->prodi->nama_singkat }}</p>
        <h1 class="font-serif font-bold text-[30px] sm:text-[36px]">Tanda Terima Ijazah</h1>
    </div>

    @if (session('pesan'))
        <p class="ok" role="status">✓ {{ session('pesan') }}</p>
    @endif

    @if ($l->tandaTerima)
        <div class="card p-5 sm:p-6 space-y-2">
            <p class="pill bg-teal-soft text-teal-ink">Diterima</p>
            <h2 class="font-serif font-bold text-[24px]">{{ \App\Services\TandaTerimaService::waktu($l->tandaTerima->diterima_at) }}</h2>
            <p class="text-body">Kode tanda terima {{ $l->tandaTerima->kode_qr }}.</p>
            <a href="{{ route('lulusan.tanda-terima') }}" target="_blank" class="btn-primary">Unduh tanda terima (PDF)</a>
        </div>
    @elseif ($alasan)
        <div class="card p-5 sm:p-6 space-y-2" role="status">
            <p class="pill bg-warn-bg text-warn-ink">Belum bisa diisi</p>
            <p class="text-[17px]">Ijazah Anda belum siap diserahkan, jadi tanda terima belum bisa diisi.</p>
            <p class="text-body">Tahap ijazah sekarang: <b>{{ $l->tahap->label() }}</b>. Halaman ini bisa dibuka lagi lewat tautan atau QR yang sama setelah ijazah berstatus <b>Siap diambil</b>.</p>
            <a href="{{ route('lulusan.draft') }}" class="btn-outline">Kembali ke ringkasan ijazah</a>
        </div>
    @else
        @if ($isian)
            <div class="card p-5 sm:p-6 space-y-2 border-2 border-teal">
                <p class="pill bg-teal-soft text-teal-ink">Sudah diisi · menunggu petugas</p>
                <p class="text-[17px]">Diisi {{ \App\Support\Tanggal::indo($isian->updated_at) }} pukul {{ $isian->updated_at->format('H.i') }}, {{ $isian->penerima === 'wakil' ? "diwakilkan ({$isian->hubungan_wakil}: {$isian->nama_wakil})" : 'diambil sendiri' }}.</p>
                <p class="text-body">Tunjukkan halaman ini atau sebutkan NIM Anda kepada petugas loket. Petugas memeriksa dokumen dan menandatangani; setelah itu tahap ijazah menjadi <b>Diterima</b> dan PDF tanda terima dikirim ke email Anda. Bila ada yang salah, isi ulang formulir di bawah.</p>
            </div>
        @else
            <p class="text-body">Isi formulir ini di HP Anda saat mengambil ijazah. Setelah itu petugas loket memeriksa dokumen dan menandatangani untuk menyelesaikan serah terima.</p>
        @endif

        <form method="POST" action="{{ route('lulusan.isi-tanda-terima.simpan') }}" enctype="multipart/form-data" class="space-y-5" novalidate
              x-data="{ penerima: @js(old('penerima', $isian->penerima ?? 'sendiri')) }">
            @csrf
            @if ($errors->any())
                <div class="err" role="alert">Periksa kembali isian yang ditandai.</div>
            @endif

            <fieldset class="card p-4 sm:p-5 space-y-3">
                <legend class="lbl text-[16px] float-left w-full">Ijazah diambil oleh</legend>
                <div class="grid grid-cols-2 gap-2.5 clear-both">
                    <label class="opt"><input type="radio" name="penerima" value="sendiri" x-model="penerima" class="w-5 h-5 accent-teal">Saya sendiri</label>
                    <label class="opt"><input type="radio" name="penerima" value="wakil" x-model="penerima" class="w-5 h-5 accent-teal">Diwakilkan</label>
                </div>
                @error('penerima') <p class="err">{{ $message }}</p> @enderror
                <div class="grid sm:grid-cols-2 gap-3 pt-1" x-show="penerima === 'wakil'" x-cloak>
                    <div><label for="nama_wakil" class="lbl">Nama wakil</label><input id="nama_wakil" name="nama_wakil" class="field" value="{{ old('nama_wakil', $isian->nama_wakil ?? '') }}">@error('nama_wakil') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                    <div><label for="hubungan_wakil" class="lbl">Hubungan</label>
                        <select id="hubungan_wakil" name="hubungan_wakil" class="field">
                            @foreach ($tt['hubungan_wakil'] as $h)<option @selected(old('hubungan_wakil', $isian->hubungan_wakil ?? '') === $h)>{{ $h }}</option>@endforeach
                        </select>@error('hubungan_wakil') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                    <div class="sm:col-span-2"><label for="hp_wakil" class="lbl">No. HP wakil</label><input id="hp_wakil" name="hp_wakil" type="tel" inputmode="tel" class="field" value="{{ old('hp_wakil', $isian->hp_wakil ?? '') }}">@error('hp_wakil') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                    <div><label for="surat_kuasa" class="lbl">Surat kuasa bermeterai @if ($isian?->surat_kuasa_path)<span class="font-normal text-muted">(sudah ada)</span>@endif</label><input id="surat_kuasa" name="surat_kuasa" type="file" accept="image/jpeg,image/png,application/pdf" class="field py-2.5">@error('surat_kuasa') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                    <div><label for="ktp_wakil" class="lbl">KTP wakil @if ($isian?->ktp_wakil_path)<span class="font-normal text-muted">(sudah ada)</span>@endif</label><input id="ktp_wakil" name="ktp_wakil" type="file" accept="image/jpeg,image/png,application/pdf" class="field py-2.5">@error('ktp_wakil') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                </div>
            </fieldset>

            <label class="card p-4 sm:p-5 flex gap-3 items-start text-[15px] leading-relaxed">
                <input name="pemeriksaan" type="checkbox" value="1" class="w-6 h-6 mt-0.5 accent-teal shrink-0" @checked(old('pemeriksaan'))>
                <span>Saya telah menerima ijazah atas nama di atas dan memeriksa bahwa nama, NIM, tempat dan tanggal lahir, program studi, serta gelar pada ijazah sudah sesuai.</span>
            </label>
            @error('pemeriksaan') <p class="err">{{ $message }}</p> @enderror

            <div class="card p-4" x-data="padTtd('ttd_penerima', null)">
                <div class="flex justify-between items-center mb-2">
                    <span class="lbl mb-0" id="lbl-ttd">Tanda tangan <span x-show="penerima === 'wakil'" x-cloak class="font-normal text-muted">(wakil)</span></span>
                    <button type="button" class="text-[14px] font-semibold underline min-h-[44px] px-2" x-on:click="ulangi()">Ulangi</button>
                </div>
                <canvas x-ref="kanvas" class="sig" aria-labelledby="lbl-ttd"></canvas>
                <input type="hidden" name="ttd_penerima" x-ref="isian">
                @error('ttd_penerima') <p class="err mt-2">{{ $message }}</p> @enderror
            </div>

            <button class="btn-primary w-full min-h-[56px] text-[17px]">{{ $isian ? 'Simpan ulang' : 'Simpan tanda terima' }}</button>
            <p class="text-[14px] text-muted text-center">Tanggal dan jam diterima dicatat oleh petugas saat ijazah diserahkan.</p>
        </form>
    @endif
</section>
</x-layouts::panada>
