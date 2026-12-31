@php
    use App\Support\Tanggal;
    $komponen = [
        'nama' => ['Nama lengkap', $l->nama],
        'nim' => ['NIM', $l->nim],
        'ttl' => ['Tempat dan tanggal lahir', trim(($l->tempat_lahir ?: '…').', '.Tanggal::indo($l->tanggalLahir()))],
    ];
@endphp
<x-layouts::panada title="Draft Ijazah">
<section class="max-w-[920px] mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-5">
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex-1">
            <p class="text-[14px] text-muted">{{ $l->prodi->nama_singkat }} · {{ $l->gelombang->nama }} · NIM {{ $l->nim }}</p>
            <h1 class="font-serif font-bold text-[30px] sm:text-[36px] leading-tight">{{ $l->nama }}</h1>
        </div>
        @unless ($terkirim)
            <span class="pill bg-warn-bg text-warn-ink">Sisa tampilan draft: {{ $sisa }} dari {{ $l->kuota_draft }}</span>
        @endunless
    </div>

    @foreach ($masalah as $m)
        <div class="err" role="alert">Ijazah Anda tertahan: {{ strtolower($m->kategori) }}. Hubungi admin jurusan.</div>
    @endforeach

    @if ($dikembalikan)
        <div class="card p-5 border-warn-line bg-warn-bg text-warn-ink space-y-1" role="alert">
            <h2 class="font-head font-bold text-[18px]">Verifikasi dikembalikan jurusan</h2>
            <p>{{ $dikembalikan->catatan }}</p>
            <p class="text-[14px]">Anda mendapat satu kesempatan tampilan tambahan. Buka draft lagi, periksa, lalu kirim ulang.</p>
        </div>
    @endif

    @if ($l->tahap === \App\Enums\TahapIjazah::SiapDiambil)
        <div class="card p-5 sm:p-6 border-2 border-teal space-y-2">
            <p class="pill bg-teal-soft text-teal-ink">Siap diambil</p>
            <h2 class="font-serif font-bold text-[26px]">Ijazah Anda siap diambil</h2>
            <p class="text-body">Ambil di loket akademik atau saat wisuda. Bawa KTP asli. Bila diwakilkan, wakil membawa surat kuasa bermeterai, KTP wakil, dan fotokopi KTP Anda.</p>
            <p class="text-body text-[15px]">Saat penyerahan, Anda (atau wakil) mengisi tanda terima dan tanda tangan, bisa langsung dari HP ini. Petugas menyelesaikan serah terima; tanggal dan jam diterima tercatat otomatis.</p>
            <a href="{{ route('lulusan.isi-tanda-terima') }}" class="btn-primary mt-2">Isi tanda terima di HP</a>
        </div>
    @elseif ($l->tahap === \App\Enums\TahapIjazah::Diterima && $l->tandaTerima)
        <div class="card p-5 sm:p-6 space-y-2">
            <p class="pill bg-teal-soft text-teal-ink">Diterima</p>
            <h2 class="font-serif font-bold text-[26px]">Ijazah diterima {{ \App\Services\TandaTerimaService::waktu($l->tandaTerima->diterima_at) }}</h2>
            <p class="text-body">{{ $l->tandaTerima->caraLabel() }}. Kode tanda terima {{ $l->tandaTerima->kode_qr }}.</p>
            <a href="{{ route('lulusan.tanda-terima') }}" target="_blank" class="btn-primary">Unduh tanda terima (PDF)</a>
        </div>
    @endif

    @if ($l->gelombang?->tahap_sumprof)
        <div class="card p-5 sm:p-6 space-y-3">
            <h2 class="font-head font-bold text-[20px]">Naskah sumpah profesi</h2>
            <p class="text-body text-[15px]">Tahap saat ini: <strong>{{ $l->gelombang->tahap_sumprof->label() }}</strong>@if ($l->gelombang->tahap_sumprof === \App\Enums\TahapSumprof::DapatDiambil). Silakan ambil di Bagian Akademik.@endif</p>
            <x-tahap-sumprof :tahap="$l->gelombang->tahap_sumprof" />
        </div>
    @endif

    {{-- ======================= SUDAH DIKIRIM ======================= --}}
    @if ($terkirim)
        <div id="lembar" class="card p-6 space-y-4 scroll-mt-20">
            <p class="pill bg-teal-soft text-teal-ink">{{ $l->tahap->label() }}</p>
            <h2 class="font-serif font-bold text-[28px]">Lembar verifikasi siap dicetak</h2>
            @if ($v && $v->lembar_diterima_at)
                <p class="ok">✓ Lembar cetak Anda sudah diterima admin jurusan pada {{ Tanggal::indo($v->lembar_diterima_at) }}.</p>
            @elseif ($v)
                <div class="rounded-xl bg-warn-bg text-warn-ink px-4 py-3">
                    <p class="font-bold">Wajib: cetak lembar ini dan serahkan ke admin Jurusan {{ $l->prodi?->jurusan?->nama }}.</p>
                    <ol class="list-decimal pl-5 mt-1 text-[15px] space-y-0.5">
                        <li>Unduh lembar verifikasi (PDF) di bawah, cetak di kertas A4.</li>
                        <li>Bawa lembar cetak ke admin jurusan.</li>
                        <li>Verifikasi baru diproses setelah lembar diterima.</li>
                    </ol>
                </div>
            @endif
            @if ($v)
                <div class="flex flex-wrap gap-5 items-center">
                    <div class="rounded-lg bg-white p-1.5 border border-line w-[144px]" role="img" aria-label="Kode QR lembar verifikasi">{!! $qr !!}</div>
                    <div class="space-y-1">
                        <p class="text-muted text-[14px]">Kode verifikasi</p>
                        <p class="font-head font-extrabold text-[26px] tracking-wide">{{ $v->kode_verifikasi }}</p>
                        <p class="text-body text-[15px]">Admin jurusan memindai QR ini untuk membuka data Anda.</p>
                    </div>
                </div>
                <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-[15px]">
                    @foreach ($komponen as $k => [$label, $nilai])
                        <div><dt class="text-muted text-[14px]">{{ $label }}</dt><dd class="font-semibold">{{ $v->{$k.'_ok'} ? 'Sesuai' : 'Tidak sesuai → '.($v->koreksi[$k]['benar'] ?? '') }}</dd></div>
                    @endforeach
                    @if ($l->judul_tugas_akhir)<div class="sm:col-span-2"><dt class="text-muted text-[14px]">Judul tugas akhir</dt><dd class="font-semibold">{{ $l->judul_tugas_akhir }}</dd></div>@endif
                    @if ($v->nik_status)<div><dt class="text-muted text-[14px]">NIK</dt><dd class="font-semibold">{{ $v->labelNik() }}</dd></div>@endif
                    <div><dt class="text-muted text-[14px]">Dikirim</dt><dd class="font-semibold">{{ Tanggal::indo($v->created_at) }} {{ $v->created_at->format('H.i') }}</dd></div>
                </dl>
                <div class="flex flex-wrap gap-2.5">
                    <a href="{{ route('lulusan.lembar') }}" target="_blank" class="btn-primary">Unduh Lembar Verifikasi (PDF)</a>
                    <a href="{{ route('cek-status', ['nim' => $l->nim]) }}" class="btn-outline">Lihat tahap ijazah</a>
                </div>
            @endif
        </div>


        <div id="tracer" class="card p-5 sm:p-6 space-y-4 scroll-mt-20">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-head font-bold text-[20px] flex-1">Tracer study</h2>
                @if ($tracer || $l->tracerManual)
                    <span class="pill bg-teal-soft text-teal-ink">Sudah mengisi</span>
                @else
                    <span class="pill bg-warn-bg text-warn-ink">Belum mengisi</span>
                @endif
            </div>
            @if ($tracer)
                <p class="text-body">Terima kasih, jawaban tracer Anda tercatat (cakupan per {{ Tanggal::indo($tracer->import->cakupan_per) }}).</p>
            @elseif ($l->tracerManual)
                <p class="text-body">Terima kasih, jawaban tracer Anda sudah dicatat petugas pada {{ Tanggal::indo($l->tracerManual->created_at) }}.</p>
            @else
                <p class="text-body"><strong>Penting:</strong> saat mengisi, tulis nama, NIM, NIK, email, dan nomor WhatsApp yang sama dengan data di PANADA agar jawaban Anda tercocokkan.</p>
                <p class="text-body">Isi tracer study sekali, sekitar 10 menit. Datanya dipakai untuk akreditasi dan perbaikan kurikulum. Status di sini diperbarui setelah bagian akademik mengimpor data tracer terbaru.</p>
                <a href="{{ config('panada.tracer.url_kuesioner') }}" target="_blank" rel="noopener" class="btn-primary">Isi Tracer Study</a>
            @endif
            <form method="POST" action="{{ route('lulusan.kontak') }}" class="grid sm:grid-cols-[1fr_1fr_auto] gap-3 items-end border-t border-line pt-4">
                @csrf
                <div>
                    <label for="kEmail" class="lbl">Email aktif</label>
                    <input id="kEmail" name="email" type="email" value="{{ old('email', $l->email) }}" class="field" autocomplete="email">
                    @error('email') <p class="err mt-2">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="kWa" class="lbl">Nomor WhatsApp</label>
                    <input id="kWa" name="no_wa" inputmode="tel" value="{{ old('no_wa', $l->no_wa ? '0'.substr($l->no_wa, 2) : '') }}" class="field" autocomplete="tel">
                    @error('no_wa') <p class="err mt-2">{{ $message }}</p> @enderror
                </div>
                <button class="btn-outline">Perbarui kontak</button>
            </form>
        </div>


        <div id="buku" class="card p-5 sm:p-6 space-y-3 scroll-mt-20">
            <h2 class="font-head font-bold text-[20px]">Buku alumni</h2>
            <p class="text-body">Kartu Anda di buku alumni angkatan {{ $l->gelombang->tanggal_lulus->format('Y') }} memuat pas foto, nama, NIM, prodi, tempat dan tanggal lahir, email, serta tanggal yudisium dan wisuda. Buku hanya bisa dibuka alumni dan petugas yang sudah masuk.</p>
            <form method="POST" action="{{ route('lulusan.privasi') }}" class="flex flex-wrap items-center gap-3">
                @csrf
                <input type="hidden" name="tampilkan_tgl_lahir" value="0">
                <label class="flex gap-3 items-center min-h-[44px]"><input type="checkbox" name="tampilkan_tgl_lahir" value="1" class="w-5 h-5 accent-teal" @checked($l->tampilkan_tgl_lahir) onchange="this.form.submit()"> Tampilkan tanggal lahir saya di buku alumni</label>
                <input type="hidden" name="tampilkan_email" value="0">
                <label class="flex gap-3 items-center min-h-[44px]"><input type="checkbox" name="tampilkan_email" value="1" class="w-5 h-5 accent-teal" @checked($l->tampilkan_email) onchange="this.form.submit()"> Tampilkan email saya di buku alumni</label>
                <noscript><button class="btn-outline btn-sm">Simpan</button></noscript>
            </form>
            <a href="{{ app(\App\Services\BukuAlumniService::class)->urlBuku($l) }}" class="btn-primary">Lihat Buku Alumni</a>
        </div>

        <div id="riwayat" class="card p-6 scroll-mt-20">
            <h2 class="font-head font-bold text-[20px] mb-3">Riwayat ijazah</h2>
            <ol class="space-y-3 border-l-2 border-line pl-4">
                @foreach ($riwayat as $r)
                    <li><p class="font-semibold">{{ \App\Enums\TahapIjazah::from($r->tahap_ke)->label() }}</p><p class="text-[14px] text-muted">{{ Tanggal::indo($r->terjadi_at) }} {{ $r->terjadi_at->format('H.i') }}</p></li>
                @endforeach
            </ol>
        </div>

    {{-- ======================= DRAFT AKTIF + FORMULIR ======================= --}}
    @elseif ($formulir)
        @if ($aktif)
        <figure class="m-0">
            <div class="overflow-x-auto rounded-lg border border-line">
                <img src="{{ route('lulusan.draft.gambar') }}?v={{ $aktif->id }}" alt="Draft ijazah berwatermark untuk NIM {{ $l->nim }}"
                     class="min-w-[560px] w-full h-auto select-none pointer-events-none" draggable="false">
            </div>
            <figcaption class="text-[14px] text-muted mt-2">Tampilan ke-{{ $aktif->ke }} dari {{ $l->kuota_draft }}. Tata letak ijazah A4 lanskap; di HP, geser untuk melihat seluruh lembar. Menyegarkan halaman dalam {{ config('panada.draft.segarkan_menit') }} menit tidak mengurangi kesempatan. Formulir di bawah tetap terbuka selama Anda belum keluar.</figcaption>
        </figure>
        @else
        <div class="card p-4 sm:p-5 text-body" role="status">Gambar draft (tampilan ke-{{ $formulir->ke }} dari {{ $l->kuota_draft }}) sudah ditutup setelah {{ config('panada.draft.segarkan_menit') }} menit. Formulir verifikasi tetap bisa dilanjutkan dan dikirim tanpa mengurangi kesempatan.</div>
        @endif

        @if ($errors->any())
            <div class="err" role="alert">Masih ada {{ $errors->count() }} isian yang perlu diperbaiki. Periksa tanda merah di bawah.</div>
        @endif

        <form method="POST" action="{{ route('lulusan.kirim') }}" enctype="multipart/form-data" class="space-y-5" novalidate
              x-data="formDraft(@js(config('panada.typo_email')))" x-on:submit="siapkanKirim($event)">
            @csrf
            <div>
                <h2 class="font-serif font-bold text-[26px]">Periksa tiga data ini</h2>
                <p class="text-body">Bandingkan dengan KTP dan ijazah terakhir, lalu tanda tangan di setiap kartu.</p>
            </div>

            @foreach ($komponen as $k => [$label, $nilai])
                <fieldset class="card p-4 sm:p-5 space-y-3" x-data="{ ok: @js(old($k.'_ok')) }">
                    <legend class="sr-only">{{ $label }}</legend>
                    <p class="text-[14px] text-muted">{{ $label }}</p>
                    <p class="font-head font-bold text-[20px] select-none">{{ $nilai }}</p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="opt"><input type="radio" name="{{ $k }}_ok" value="1" x-model="ok" class="w-5 h-5 accent-teal" @checked(old($k.'_ok') === '1')>Sesuai</label>
                        <label class="opt opt-bad"><input type="radio" name="{{ $k }}_ok" value="0" x-model="ok" class="w-5 h-5 accent-teal" @checked(old($k.'_ok') === '0')>Tidak sesuai</label>
                    </div>
                    @error($k.'_ok') <p class="err">{{ $message }}</p> @enderror
                    <div x-show="ok === '0'" x-cloak class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label for="{{ $k }}_benar" class="lbl">{{ $label }} yang benar</label>
                            <input id="{{ $k }}_benar" name="{{ $k }}_benar" value="{{ old($k.'_benar') }}" class="field">
                            @error($k.'_benar') <p class="err mt-2">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="bukti_{{ $k }}" class="lbl">Bukti (foto KTP / ijazah terakhir)</label>
                            <input id="bukti_{{ $k }}" name="bukti_{{ $k }}" type="file" accept="image/jpeg,image/png,application/pdf" class="field py-2.5">
                            @error('bukti_'.$k) <p class="err mt-2">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div x-data="padTtd('ttd_{{ $k }}', @js(old('ttd_'.$k)))">
                        <div class="flex justify-between items-center mb-2">
                            <span class="lbl mb-0" id="lbl-ttd-{{ $k }}">Tanda tangan / paraf</span>
                            <button type="button" class="text-[14px] font-semibold underline min-h-[44px] px-2" x-on:click="ulangi()">Ulangi</button>
                        </div>
                        <canvas x-ref="kanvas" class="sig" aria-labelledby="lbl-ttd-{{ $k }}"></canvas>
                        <input type="hidden" name="ttd_{{ $k }}" x-ref="isian" value="{{ old('ttd_'.$k) }}">
                        @error('ttd_'.$k) <p class="err mt-2">{{ $message }}</p> @enderror
                    </div>
                </fieldset>
            @endforeach

            @php $nikAda = (bool) \App\Support\Normalisasi::nik($l->nik); @endphp
            <fieldset class="card p-4 sm:p-5 space-y-3" x-data="{ ok: @js(old('nik_ok')) }">
                <legend class="sr-only">NIK</legend>
                <p class="text-[14px] text-muted">NIK (Nomor Induk Kependudukan)</p>
                @if ($nikAda)
                    <p class="font-head font-bold text-[20px] select-none tracking-wide">{{ \App\Models\Lulusan::samarkanNik($l->nik) }}</p>
                    <p class="text-[14px] text-muted">Cocokkan 4 angka awal dan 4 angka akhir dengan KTP Anda.</p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="opt"><input type="radio" name="nik_ok" value="1" x-model="ok" class="w-5 h-5 accent-teal" @checked(old('nik_ok') === '1')>Sesuai</label>
                        <label class="opt opt-bad"><input type="radio" name="nik_ok" value="0" x-model="ok" class="w-5 h-5 accent-teal" @checked(old('nik_ok') === '0')>Tidak sesuai</label>
                    </div>
                    @error('nik_ok') <p class="err">{{ $message }}</p> @enderror
                @else
                    <p class="rounded-xl bg-warn-bg text-warn-ink px-4 py-3 text-[15px]">NIK Anda belum tercatat atau tidak lengkap. Isi 16 digit sesuai KTP; ijazah tidak bisa dicetak tanpa NIK.</p>
                @endif
                <div @if ($nikAda) x-show="ok === '0'" x-cloak @endif class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label for="nik_benar" class="lbl">{{ $nikAda ? 'NIK yang benar' : 'NIK sesuai KTP' }}</label>
                        <input id="nik_benar" name="nik_benar" value="{{ old('nik_benar') }}" class="field" inputmode="numeric" maxlength="20" autocomplete="off" placeholder="16 digit">
                        @error('nik_benar') <p class="err mt-2">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nik_benar_confirmation" class="lbl">Ulangi NIK</label>
                        <input id="nik_benar_confirmation" name="nik_benar_confirmation" value="{{ old('nik_benar_confirmation') }}" class="field" inputmode="numeric" maxlength="20" autocomplete="off" onpaste="return false">
                    </div>
                    @if ($nikAda)
                        <div class="sm:col-span-2">
                            <label for="bukti_nik" class="lbl">Bukti (foto KTP)</label>
                            <input id="bukti_nik" name="bukti_nik" type="file" accept="image/jpeg,image/png,application/pdf" class="field py-2.5">
                            @error('bukti_nik') <p class="err mt-2">{{ $message }}</p> @enderror
                            <p class="text-[14px] text-muted mt-1">NIK baru diperiksa admin jurusan sebelum dipakai.</p>
                        </div>
                    @endif
                </div>
                <p class="text-[14px] text-body border-t border-line pt-3"><strong>Tracer study:</strong> NIK, nama, NIM, email, dan nomor WhatsApp dipakai untuk mencocokkan jawaban tracer study dengan data Anda. Saat mengisi tracer study, tulis data yang <strong>sama persis</strong> dengan di sini.</p>
            </fieldset>

            <div class="card p-4 sm:p-5 space-y-2">
                <label for="judul_tugas_akhir" class="lbl">Judul tugas akhir (KTI / skripsi / laporan tugas akhir)</label>
                <textarea id="judul_tugas_akhir" name="judul_tugas_akhir" rows="3" maxlength="500" class="field py-3">{{ old('judul_tugas_akhir', $l->judul_tugas_akhir) }}</textarea>
                <p class="text-[14px] text-muted">Tulis lengkap sesuai lembar pengesahan. Judul ini dimuat di buku alumni.</p>
                @error('judul_tugas_akhir') <p class="err">{{ $message }}</p> @enderror
            </div>

            <label class="card p-4 sm:p-5 flex gap-3 items-start text-[15px] leading-relaxed">
                <input name="pernyataan" type="checkbox" value="1" class="w-6 h-6 mt-0.5 accent-teal shrink-0" @checked(old('pernyataan'))>
                <span>Saya menyatakan bahwa nama, NIM, NIK, serta tempat dan tanggal lahir pada draft ijazah ini telah saya periksa dan sesuai dengan KTP dan ijazah terakhir saya. Apabila di kemudian hari terdapat kesalahan, hal tersebut merupakan kelalaian saya pribadi dan saya siap menanggung segala konsekuensinya.</span>
            </label>
            @error('pernyataan') <p class="err">{{ $message }}</p> @enderror

            <div class="card p-4 sm:p-5 grid sm:grid-cols-2 gap-4">
                <h2 class="sm:col-span-2 font-serif font-bold text-[24px]">Kontak aktif</h2>
                <div>
                    <label for="email" class="lbl">Email aktif</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $l->email) }}" class="field" autocomplete="email" placeholder="nama@gmail.com" x-model="email">
                    <p class="text-[14px] mt-1 text-muted" x-show="!saran">Untuk lembar verifikasi dan tanda terima.</p>
                    <p class="text-[14px] mt-1 text-warn-ink" x-show="saran" x-cloak>Maksud Anda <button type="button" class="underline font-semibold" x-on:click="email = saran" x-text="saran"></button>?</p>
                    @error('email') <p class="err mt-2">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email_confirmation" class="lbl">Ulangi email</label>
                    <input id="email_confirmation" name="email_confirmation" type="email" value="{{ old('email_confirmation') }}" class="field" autocomplete="off" onpaste="return false">
                </div>
                <div>
                    <label for="no_wa" class="lbl">Nomor WhatsApp</label>
                    <input id="no_wa" name="no_wa" type="tel" value="{{ old('no_wa', $l->no_wa) }}" class="field" inputmode="tel" autocomplete="tel" placeholder="0812 3456 7890">
                    <p class="text-[14px] mt-1 text-muted">Format 08… atau +62…</p>
                    @error('no_wa') <p class="err mt-2">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="card p-4 sm:p-5 flex flex-wrap gap-5 items-start" x-data="pasFoto({{ config('panada.foto.min_lebar') }}, {{ config('panada.foto.min_tinggi') }})">
                <div class="w-[120px] aspect-[3/4] rounded-xl bg-teal-soft text-teal-ink flex items-center justify-center text-center text-[14px] overflow-hidden shrink-0">
                    <img x-show="pratinjau" x-cloak :src="pratinjau" alt="Pratinjau pas foto" class="w-full h-full object-cover">
                    <span x-show="!pratinjau">Pas foto 3×4</span>
                </div>
                <div class="flex-[1_1_220px] space-y-2">
                    <h2 class="font-serif font-bold text-[24px]">Pas foto buku alumni</h2>
                    <ul class="list-disc pl-5 text-[15px] text-body">
                        <li>Latar polos, pakaian seragam dan jas almamater</li>
                        <li>Tanpa kacamata; kerudung putih bagi yang berkerudung</li>
                        <li>Min. {{ config('panada.foto.min_lebar') }}×{{ config('panada.foto.min_tinggi') }} px, maks. 2 MB, dipotong 3:4</li>
                    </ul>
                    <label class="btn-outline cursor-pointer">Pilih foto<input type="file" accept="image/jpeg,image/png" class="sr-only" x-on:change="pilih($event)"></label>
                    <input type="file" name="foto" x-ref="hasil" class="hidden" accept="image/jpeg,image/png">
                    <p class="text-[14px]" :class="galat ? 'text-warn-ink font-semibold' : 'text-muted'" x-text="pesan"></p>
                    @error('foto') <p class="err">{{ $message }}</p> @enderror
                </div>
                <div x-show="memotong" x-cloak class="w-full space-y-3">
                    <div class="max-h-[60vh] overflow-hidden rounded-xl bg-black"><img x-ref="sumber" alt="Potong foto" class="block max-w-full"></div>
                    <div class="flex gap-2.5"><button type="button" class="btn-primary btn-sm" x-on:click="gunakan()">Gunakan foto</button><button type="button" class="btn-outline btn-sm" x-on:click="batal()">Batal</button></div>
                </div>
            </div>

            <button class="btn-primary w-full min-h-[56px] text-[17px]">Kirim &amp; Buat Lembar Verifikasi</button>
        </form>

    {{-- ======================= GERBANG / HABIS ======================= --}}
    @elseif (! $draftSiap)
        <div class="card p-6 space-y-2">
            <h2 class="font-head font-bold text-[20px]">Draft ijazah belum dibuka</h2>
            <p class="text-body">Bagian akademik sedang menetapkan tanggal ijazah untuk {{ $l->gelombang->nama }} tahun akademik {{ $l->gelombang->tahun_akademik }}. Anda akan dapat membuka draft setelah diumumkan. Kesempatan membuka draft ({{ $l->kuota_draft }} kali) belum terpakai.</p>
        </div>
    @elseif ($sisa > 0)
        <form method="POST" action="{{ route('lulusan.buka') }}" class="card p-6 space-y-4" x-data="{ siap: false }">
            @csrf
            <h2 class="font-head font-bold text-[20px]">Sebelum membuka draft</h2>
            <p class="text-body">Draft hanya dapat ditampilkan {{ $l->kuota_draft }} kali. Ini tampilan ke-{{ $dipakai + 1 }} dari {{ $l->kuota_draft }}. Siapkan KTP dan ijazah terakhir Anda sebelum melanjutkan.</p>
            <label class="flex gap-3 items-start text-[15px]"><input name="siap" value="1" type="checkbox" x-model="siap" class="w-5 h-5 mt-0.5 accent-teal shrink-0">Saya sudah menyiapkan KTP dan ijazah terakhir.</label>
            @error('siap') <p class="err">{{ $message }}</p> @enderror
            <button class="btn-primary w-full sm:w-auto" :disabled="!siap">Buka Draft</button>
        </form>
    @else
        <div class="card p-6 border-warn-line bg-warn-bg text-warn-ink space-y-3">
            <h2 class="font-head font-bold text-[20px]">Kesempatan melihat draft sudah habis</h2>
            <p>Draft sudah ditampilkan {{ $dipakai }} kali. Ajukan reset lewat <a href="{{ route('bantuan', ['masalah' => 'kuota']) }}" class="underline font-semibold">halaman Bantuan</a> atau ke admin jurusan; reset hanya disetujui bagian akademik.</p>
        </div>
    @endif
</section>

@push('skrip')
<script>
    function pasFoto(minW, minH) {
        return {
            cropper: null, memotong: false, pratinjau: null, galat: false,
            pesan: 'Belum ada foto.',
            pilih(e) {
                const f = e.target.files[0]; e.target.value = '';
                if (!f) return;
                if (!['image/jpeg', 'image/png'].includes(f.type)) { this.galat = true; this.pesan = 'Pilih berkas JPG atau PNG.'; return; }
                const url = URL.createObjectURL(f);
                const img = new Image();
                img.onload = () => {
                    if (img.naturalWidth < minW || img.naturalHeight < minH) {
                        this.galat = true; this.pesan = `Foto terlalu kecil (${img.naturalWidth}×${img.naturalHeight}). Minimal ${minW}×${minH} piksel.`; return;
                    }
                    this.$refs.sumber.src = url; this.memotong = true; this.galat = false;
                    this.pesan = 'Geser dan perbesar foto, lalu tekan Gunakan foto.';
                    this.$nextTick(() => {
                        this.cropper?.destroy();
                        this.cropper = new window.Cropper(this.$refs.sumber, { aspectRatio: 3 / 4, viewMode: 1, autoCropArea: 1, background: false });
                    });
                };
                img.src = url;
            },
            gunakan() {
                const data = this.cropper.getData(true);
                const lebar = Math.max(minW, Math.min(1200, data.width));
                const kanvas = this.cropper.getCroppedCanvas({ width: lebar, height: Math.round(lebar * 4 / 3), fillColor: '#fff' });
                if (data.width < minW * 0.98) { this.galat = true; this.pesan = `Area potong terlalu kecil. Perkecil zoom agar lebar minimal ${minW} piksel.`; return; }
                const kirim = (q) => kanvas.toBlob((blob) => {
                    if (blob.size > 2 * 1024 * 1024 && q > 0.5) return kirim(q - 0.1);
                    const dt = new DataTransfer();
                    dt.items.add(new File([blob], 'pas-foto.jpg', { type: 'image/jpeg' }));
                    this.$refs.hasil.files = dt.files;
                    this.pratinjau = URL.createObjectURL(blob);
                    this.pesan = `Foto siap (${kanvas.width}×${kanvas.height}, ${Math.round(blob.size / 1024)} KB).`;
                    this.galat = false; this.memotong = false; this.cropper.destroy(); this.cropper = null;
                }, 'image/jpeg', q);
                kirim(0.9);
            },
            batal() { this.memotong = false; this.cropper?.destroy(); this.cropper = null; this.pesan = 'Belum ada foto.'; },
        };
    }

    function formDraft(typo) {
        return {
            email: @js(old('email', $l->email ?? '')),
            get saran() {
                const [u, d] = (this.email || '').toLowerCase().trim().split('@');
                return d && typo[d] ? `${u}@${typo[d]}` : null;
            },
            siapkanKirim(e) {
                const btn = e.target.querySelector('button:not([type=button])');
                if (btn) { btn.disabled = true; btn.textContent = 'Mengirim…'; }
            },
        };
    }
</script>
@endpush
</x-layouts::panada>
