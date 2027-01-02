@php
    use App\Services\TandaTerimaService;
    use App\Support\Tanggal;
    $tt = config('panada.tanda_terima');
    $sekarang = now();
@endphp
<x-layouts::panada title="Tanda Terima" :petugas="true">
<section class="max-w-[820px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <p class="text-[14px] text-muted">Wajib diisi sebelum ijazah diserahkan</p>
        <h1 class="font-serif font-bold text-[32px] sm:text-[38px]">Tanda Terima Ijazah</h1>
        <p class="mt-2 flex flex-wrap gap-2"><a href="{{ route('admin.tanda-terima.massal') }}" class="btn-outline btn-sm">Tanda terima wisuda massal (per gelombang)</a>
            <a href="{{ route('admin.tanda-terima.qr') }}" class="btn-outline btn-sm">QR isi tanda terima lulusan</a></p>
    </div>

    <form data-panduan="terima-nim" method="GET" action="{{ route('admin.tanda-terima') }}" class="card p-4 sm:p-5 grid sm:grid-cols-[1fr_auto] gap-3 items-end">
        <div>
            <label for="nim" class="lbl">NIM lulusan</label>
            <input id="nim" name="nim" value="{{ $nim }}" class="field" inputmode="numeric" list="daftar-siap" placeholder="Ketik atau pilih NIM" autocomplete="off">
            <datalist id="daftar-siap">
                @foreach ($siap as $s)
                    <option value="{{ $s->nim }}">{{ $s->nama }} · {{ $s->prodi->nama_singkat }}</option>
                @endforeach
            </datalist>
            <p class="text-[14px] text-muted mt-1">{{ $siap->count() }} ijazah berstatus Siap diambil.</p>
        </div>
        <button class="btn-navy">Muat data</button>
    </form>

    @if ($nim !== '' && ! $l)
        <p class="err" role="alert">NIM {{ $nim }} tidak ditemukan.</p>
    @endif

    @if ($l)
        <div data-panduan="terima-data" class="rounded-2xl bg-navy text-white p-5 sm:p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-[14px]">
            <div class="col-span-2 sm:col-span-4">
                <p class="font-head font-bold text-lime text-[13px]">{{ $l->tahap->label() }}</p>
                <p class="font-serif font-bold text-[24px]">{{ $l->nama }}</p>
            </div>
            <div><p class="opacity-75">NIM</p><p class="font-semibold">{{ $l->nim }}</p></div>
            <div><p class="opacity-75">Program studi</p><p class="font-semibold">{{ $l->prodi->nama_singkat }}</p></div>
            <div class="col-span-2"><p class="opacity-75">Nomor Ijazah Nasional</p><p class="font-semibold break-all">{{ $l->pin ?: 'belum diisi' }}</p></div>
            <div class="col-span-2"><p class="opacity-75">Nomor blanko</p><p class="font-semibold">{{ $l->cetak->first()?->nomor_blanko ?: '–' }}</p></div>
            <div class="col-span-2"><p class="opacity-75">Profil</p><a href="{{ route('admin.lulusan', $l) }}" class="font-semibold underline">Riwayat proses</a></div>
        </div>

        @php $isian = $l->pengisianTandaTerima; @endphp
        @unless ($l->tandaTerima)
            @php $tautan = route('terima', $l->nim); @endphp
            <div data-panduan="terima-qr" class="card p-4 sm:p-5 grid grid-cols-[112px_1fr] gap-4 items-center">
                <img src="{{ \App\Support\Qr::dataUri($tautan, 112) }}" alt="QR isi tanda terima {{ $l->nim }}" class="w-28 h-28 bg-white rounded-lg p-1">
                <div class="space-y-2 min-w-0">
                    <p class="font-head font-bold">Tautan isi tanda terima untuk lulusan</p>
                    <p class="text-[14px] text-muted break-all">{{ $tautan }}</p>
                    <p class="text-[14px] text-body">Lulusan memindai QR ini dengan HP-nya, masuk dengan NIM dan tanggal lahir, lalu mengisi penerima dan tanda tangan.{{ $alasan ? ' Formulir baru terbuka setelah ijazah berstatus Siap diambil.' : '' }}</p>
                    <div class="flex flex-wrap gap-2">
                        @if ($l->no_wa && ($wa = \App\Services\Kontak::wa($l->no_wa)))
                            <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode("Yth. {$l->nama}, silakan isi tanda terima ijazah di HP Anda saat pengambilan: {$tautan}") }}" target="_blank" rel="noopener" class="btn-primary btn-sm">Kirim lewat WhatsApp</a>
                        @endif
                        <button type="button" class="btn-outline btn-sm" x-data x-on:click="navigator.clipboard.writeText(@js($tautan)); $el.textContent = 'Tersalin'">Salin tautan</button>
                    </div>
                </div>
            </div>
        @endunless
        @if ($l->tandaTerima)
            @php $r = $l->tandaTerima; @endphp
            <div data-panduan="terima-selesai" class="card p-5 sm:p-6 space-y-2">
                <p class="pill bg-teal-soft text-teal-ink">Diterima</p>
                <h2 class="font-serif font-bold text-[24px]">{{ TandaTerimaService::waktu($r->diterima_at) }}</h2>
                <p class="text-body">{{ $r->caraLabel() }}{{ $r->acara_wisuda ? ' · '.$r->acara_wisuda : '' }} ·
                    {{ $r->penerima === 'wakil' ? "diwakilkan ({$r->hubungan_wakil}: {$r->nama_wakil})" : 'diterima lulusan' }} ·
                    petugas {{ $r->petugas->name }} · kode {{ $r->kode_qr }}</p>
                <p class="text-body">Dokumen: {{ implode(', ', $r->dokumenLabel()) }}</p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <a href="{{ route('admin.tanda-terima.pdf', $r) }}" target="_blank" class="btn-primary btn-sm">PDF tanda terima</a>
                    @foreach (['surat_kuasa_path' => ['surat-kuasa', 'Surat kuasa'], 'ktp_wakil_path' => ['ktp-wakil', 'KTP wakil'], 'bukti_wisuda_path' => ['bukti-wisuda', 'Daftar terima wisuda'], 'foto_path' => ['foto', 'Foto serah terima']] as $kolom => [$jenis, $label])
                        @if ($r->{$kolom})
                            <a href="{{ route('admin.tanda-terima.berkas', [$r, $jenis]) }}" target="_blank" class="btn-outline btn-sm">{{ $label }}</a>
                        @endif
                    @endforeach
                </div>
            </div>
        @elseif ($alasan)
            <p class="err" role="alert">{{ $alasan }}</p>
        @else
            <form method="POST" action="{{ route('admin.tanda-terima.simpan', $l) }}" enctype="multipart/form-data" class="space-y-5" novalidate
                  x-data="{ cara: @js($cara), penerima: @js(old('penerima', 'sendiri')) }">
                @csrf
                @if ($errors->any())
                    <div class="err" role="alert">Periksa kembali isian yang ditandai.</div>
                @endif
                @if ($isian)
                    <input type="hidden" name="pakai_isian" value="1">
                    <div class="card p-4 sm:p-5 border-2 border-teal grid sm:grid-cols-[1fr_200px] gap-4 items-center" x-show="cara === 'loket'">
                        <div class="space-y-1">
                            <p class="pill bg-teal-soft text-teal-ink">Sudah diisi lulusan dari HP</p>
                            <p class="text-[15px]">{{ \App\Support\Tanggal::indo($isian->updated_at) }} pukul {{ $isian->updated_at->format('H.i') }} ·
                                {{ $isian->penerima === 'wakil' ? "diwakilkan ({$isian->hubungan_wakil}: {$isian->nama_wakil}, {$isian->hp_wakil})" : 'diambil sendiri' }}</p>
                            <div class="flex flex-wrap gap-2 pt-1">
                                @if ($isian->surat_kuasa_path)<a href="{{ route('admin.tanda-terima.isian', [$l, 'surat-kuasa']) }}" target="_blank" class="btn-outline btn-sm">Surat kuasa</a>@endif
                                @if ($isian->ktp_wakil_path)<a href="{{ route('admin.tanda-terima.isian', [$l, 'ktp-wakil']) }}" target="_blank" class="btn-outline btn-sm">KTP wakil</a>@endif
                            </div>
                            <p class="text-[14px] text-muted">Penerima, berkas wakil, dan tanda tangan penerima diambil dari isian ini. Petugas cukup memeriksa dokumen, waktu, dan tanda tangan petugas.</p>
                        </div>
                        <img src="{{ route('admin.tanda-terima.isian', [$l, 'ttd']) }}" alt="Tanda tangan penerima" class="w-full h-24 object-contain bg-white rounded-lg border border-line">
                    </div>
                @endif

                <fieldset data-panduan="terima-cara" class="card p-4 sm:p-5 space-y-3">
                    <legend class="lbl text-[16px] float-left w-full">Cara penyerahan</legend>
                    <div class="grid sm:grid-cols-2 gap-2.5 clear-both">
                        <label class="opt"><input type="radio" name="cara" value="loket" x-model="cara" class="w-5 h-5 accent-teal">Di loket akademik (diisi lulusan)</label>
                        <label class="opt"><input type="radio" name="cara" value="wisuda" x-model="cara" class="w-5 h-5 accent-teal">Diberikan saat wisuda (diisi admin)</label>
                    </div>
                </fieldset>

                <div data-panduan="terima-waktu" class="card p-4 sm:p-5 border-2 border-teal">
                    <p class="lbl text-[16px]">Tanggal dan jam diterima</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label for="tanggal" class="sr-only">Tanggal diterima</label><input id="tanggal" name="tanggal" type="date" class="field" value="{{ old('tanggal', $sekarang->format('Y-m-d')) }}" max="{{ $sekarang->format('Y-m-d') }}"></div>
                        <div><label for="jam" class="sr-only">Jam diterima</label><input id="jam" name="jam" type="time" class="field" value="{{ old('jam', $sekarang->format('H:i')) }}"></div>
                    </div>
                    @error('tanggal') <p class="err mt-2">{{ $message }}</p> @enderror
                    @error('jam') <p class="err mt-2">{{ $message }}</p> @enderror
                    <p class="text-[14px] text-muted mt-2" x-show="cara === 'loket'">Terisi waktu sekarang. Bila serah terima dicatat menyusul, ubah dan tulis alasannya.</p>
                    <p class="text-[14px] text-muted mt-2" x-show="cara === 'wisuda'" x-cloak>Isi dengan tanggal dan jam acara wisuda saat ijazah diberikan.</p>
                    <div class="mt-3" x-show="cara === 'loket'">
                        <label for="alasan_koreksi_tanggal" class="lbl">Alasan koreksi waktu (bila berbeda dari sekarang)</label>
                        <input id="alasan_koreksi_tanggal" name="alasan_koreksi_tanggal" class="field" value="{{ old('alasan_koreksi_tanggal') }}" placeholder="mis. serah terima dicatat menyusul">
                        @error('alasan_koreksi_tanggal') <p class="err mt-2">{{ $message }}</p> @enderror
                    </div>
                </div>

                <fieldset data-panduan="terima-penerima" class="card p-4 sm:p-5 space-y-3" x-show="cara === 'loket' && {{ $isian ? 'false' : 'true' }}">
                    <legend class="lbl text-[16px] float-left w-full">Ijazah diambil oleh</legend>
                    <div class="grid grid-cols-2 gap-2.5 clear-both">
                        <label class="opt"><input type="radio" name="penerima" value="sendiri" x-model="penerima" class="w-5 h-5 accent-teal">Sendiri</label>
                        <label class="opt"><input type="radio" name="penerima" value="wakil" x-model="penerima" class="w-5 h-5 accent-teal">Diwakilkan</label>
                    </div>
                    @error('penerima') <p class="err">{{ $message }}</p> @enderror
                    <div class="grid sm:grid-cols-2 gap-3 pt-1" x-show="penerima === 'wakil'" x-cloak>
                        <div><label for="nama_wakil" class="lbl">Nama wakil</label><input id="nama_wakil" name="nama_wakil" class="field" value="{{ old('nama_wakil') }}">@error('nama_wakil') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                        <div><label for="hubungan_wakil" class="lbl">Hubungan</label>
                            <select id="hubungan_wakil" name="hubungan_wakil" class="field">
                                @foreach ($tt['hubungan_wakil'] as $h)<option @selected(old('hubungan_wakil') === $h)>{{ $h }}</option>@endforeach
                            </select>@error('hubungan_wakil') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                        <div><label for="hp_wakil" class="lbl">No. HP wakil</label><input id="hp_wakil" name="hp_wakil" type="tel" inputmode="tel" class="field" value="{{ old('hp_wakil') }}">@error('hp_wakil') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                        <div><label for="surat_kuasa" class="lbl">Surat kuasa bermeterai</label><input id="surat_kuasa" name="surat_kuasa" type="file" accept="image/jpeg,image/png,application/pdf" class="field py-2.5">@error('surat_kuasa') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                        <div><label for="ktp_wakil" class="lbl">KTP wakil</label><input id="ktp_wakil" name="ktp_wakil" type="file" accept="image/jpeg,image/png,application/pdf" class="field py-2.5">@error('ktp_wakil') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                    </div>
                </fieldset>

                <div class="card p-4 sm:p-5 space-y-3" x-show="cara === 'wisuda'" x-cloak>
                    <p class="lbl text-[16px]">Bukti penyerahan saat wisuda</p>
                    <div><label for="acara_wisuda" class="lbl">Acara</label><input id="acara_wisuda" name="acara_wisuda" class="field" value="{{ old('acara_wisuda', $tt['acara_wisuda'].' '.$sekarang->year) }}">@error('acara_wisuda') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                    <div><label for="bukti_wisuda" class="lbl">Foto/scan daftar terima wisuda yang ditandatangani lulusan</label><input id="bukti_wisuda" name="bukti_wisuda" type="file" accept="image/jpeg,image/png,application/pdf" class="field py-2.5">@error('bukti_wisuda') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                    <p class="text-[14px] text-muted">Tanda tangan lulusan diambil dari daftar terima wisuda, jadi kotak tanda tangan penerima tidak wajib.</p>
                </div>

                <fieldset data-panduan="terima-dokumen" class="card p-4 sm:p-5 space-y-1">
                    <legend class="lbl text-[16px] float-left w-full">Dokumen yang diterima</legend>
                    @foreach ($tt['dokumen'] as $k => $label)
                        <label class="flex items-center gap-3 min-h-[44px] clear-both"><input type="checkbox" name="dokumen[]" value="{{ $k }}" class="w-5 h-5 accent-teal" @checked(in_array($k, old('dokumen', ['ijazah', 'transkrip']), true))>{{ $label }}</label>
                    @endforeach
                    @error('dokumen') <p class="err">{{ $message }}</p> @enderror
                </fieldset>

                <label class="card p-4 sm:p-5 flex gap-3 items-start text-[15px] leading-relaxed">
                    <input name="pemeriksaan" type="checkbox" value="1" class="w-6 h-6 mt-0.5 accent-teal shrink-0" @checked(old('pemeriksaan'))>
                    <span x-show="cara === 'loket'">Saya telah menerima ijazah di atas dan memeriksa bahwa nama, NIM, tempat dan tanggal lahir, program studi, serta gelar pada ijazah sudah sesuai.</span>
                    <span x-show="cara === 'wisuda'" x-cloak>Saya, petugas, menyatakan ijazah telah diserahkan kepada lulusan di atas dan datanya sudah diperiksa bersama penerima.</span>
                </label>
                @error('pemeriksaan') <p class="err">{{ $message }}</p> @enderror

                <div data-panduan="terima-ttd" class="grid sm:grid-cols-2 gap-4">
                    <div class="card p-4" x-data="padTtd('ttd_penerima', null)" :class="cara === 'wisuda' && 'opacity-60'" @if ($isian) x-show="cara === 'wisuda'" x-cloak @endif>
                        <div class="flex justify-between items-center mb-2">
                            <span class="lbl mb-0" id="lbl-ttd-penerima">Tanda tangan penerima <span x-show="cara === 'wisuda'" x-cloak class="font-normal text-muted">(tidak wajib)</span></span>
                            <button type="button" class="text-[14px] font-semibold underline min-h-[44px] px-2" x-on:click="ulangi()">Ulangi</button>
                        </div>
                        <canvas x-ref="kanvas" class="sig" aria-labelledby="lbl-ttd-penerima"></canvas>
                        <input type="hidden" name="ttd_penerima" x-ref="isian">
                        @error('ttd_penerima') <p class="err mt-2">{{ $message }}</p> @enderror
                    </div>
                    <div class="card p-4" x-data="padTtd('ttd_petugas', null)">
                        <div class="flex justify-between items-center mb-2">
                            <span class="lbl mb-0" id="lbl-ttd-petugas">Tanda tangan petugas</span>
                            <button type="button" class="text-[14px] font-semibold underline min-h-[44px] px-2" x-on:click="ulangi()">Ulangi</button>
                        </div>
                        <canvas x-ref="kanvas" class="sig" aria-labelledby="lbl-ttd-petugas"></canvas>
                        <input type="hidden" name="ttd_petugas" x-ref="isian">
                        @error('ttd_petugas') <p class="err mt-2">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="card p-4 sm:p-5">
                    <label for="foto" class="lbl">Foto saat serah terima (opsional)</label>
                    <input id="foto" name="foto" type="file" accept="image/*" capture="environment" class="field py-2.5">
                    @error('foto') <p class="err mt-2">{{ $message }}</p> @enderror
                </div>

                <button data-panduan="terima-simpan" class="btn-primary w-full min-h-[56px] text-[17px]">Simpan Tanda Terima</button>
                <p class="text-[14px] text-muted text-center">Setelah disimpan, tahap menjadi Diterima dan PDF tanda terima dikirim ke email lulusan{{ $l->email ? ' ('.$l->email.')' : '' }}.</p>
            </form>
        @endif
    @endif

    @if ($terbaru->isNotEmpty())
        <div class="card p-4 sm:p-5">
            <h2 class="font-serif font-bold text-[22px] mb-2">Tanda terima terbaru</h2>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Lulusan</th><th>Diterima</th><th>Cara</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($terbaru as $r)
                            <tr>
                                <td><a class="font-semibold underline" href="{{ route('admin.tanda-terima', ['nim' => $r->lulusan->nim]) }}">{{ $r->lulusan->nama }}</a><br><span class="text-muted text-[13px]">{{ $r->lulusan->nim }} · {{ $r->lulusan->prodi->nama_singkat }}</span></td>
                                <td>{{ Tanggal::indo($r->diterima_at) }} {{ $r->diterima_at->format('H.i') }}</td>
                                <td>{{ $r->cara === 'wisuda' ? 'Wisuda' : 'Loket' }}</td>
                                <td><a href="{{ route('admin.tanda-terima.pdf', $r) }}" target="_blank" class="underline">PDF</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</section>
</x-layouts::panada>
