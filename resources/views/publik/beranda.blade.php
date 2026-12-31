@php
    use App\Support\Tanggal;

    $persen = fn (int $n): int => $angka['lulusan'] ? (int) round($n / $angka['lulusan'] * 100) : 0;
    $tahapan = ['Draft diperiksa', 'Disetujui jurusan', 'Dicetak', 'Ditandatangani', 'Siap diambil', 'Diterima'];
@endphp
<x-layouts::panada>
    <section class="relative overflow-hidden bg-navy-band text-white">
        {{-- Roset garis pengaman, seperti pada kertas ijazah. --}}
        <svg class="brd-rosa" viewBox="-400 -400 800 800" fill="none" stroke="currentColor" aria-hidden="true">
            <defs><ellipse id="brdDaun" rx="385" ry="128"/><ellipse id="brdInti" rx="190" ry="74"/></defs>
            @for ($i = 0; $i < 30; $i++)<use href="#brdDaun" transform="rotate({{ $i * 6 }})"/>@endfor
            @for ($i = 0; $i < 18; $i++)<use href="#brdInti" transform="rotate({{ $i * 10 }})"/>@endfor
        </svg>

        <div class="relative max-w-[1240px] mx-auto px-4 sm:px-6 pt-12 pb-24 sm:pt-20 sm:pb-32 grid lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] gap-12 lg:gap-16 items-center">
            <div>
                <h1 class="font-serif font-bold text-[min(7.7vw,48px)] lg:text-[40px] xl:text-[48px] leading-[1.1] tracking-[-0.015em]"><span class="block">Selamat, Lulusan {{ $tahun }}.</span> Pastikan ijazahmu benar sejak draft.</h1>
                <p class="mt-6 text-[17px] sm:text-[19px] text-white/85 max-w-[560px]">Periksa nama, NIM, serta tempat dan tanggal lahir, lalu pantau ijazahmu sampai siap diambil. Cukup dari HP.</p>
                <div class="mt-8 grid sm:flex sm:flex-wrap gap-3">
                    <a href="{{ route('lulusan.masuk') }}" class="btn-lime min-h-[56px] px-7">Cek Draft Ijazah</a>
                    <a href="{{ route('cek-status') }}" class="btn min-h-[56px] px-7 border-[1.5px] border-white/50 text-white hover:bg-white/10">Cek Status Ijazah</a>
                </div>
                <p class="mt-5 text-[15px] text-white/80">Tidak bisa masuk? <a href="{{ route('bantuan') }}" class="inline-flex items-center min-h-11 underline underline-offset-4 font-bold text-white">Minta bantuan di sini</a></p>
            </div>

            <div class="brd-lembar" role="img" aria-label="Contoh draft ijazah dengan data fiktif: nama, NIM, serta tempat dan tanggal lahir sudah dicek dan ditandatangani">
                <div class="brd-isi" aria-hidden="true">
                    <div class="flex items-center justify-between gap-3">
                        <img src="{{ asset('img/kemenkes-poltekkes.png') }}" alt="" class="h-7 sm:h-9 w-auto">
                        <span class="brd-redup text-[13px] font-semibold">Contoh, data fiktif</span>
                    </div>
                    <p class="mt-5 text-center font-serif font-bold text-[30px] sm:text-[38px] leading-none">Draft Ijazah</p>
                    <dl class="mt-5 sm:mt-6">
                        @foreach (['Nama' => 'Maria Fiktif Contoh', 'NIM' => '711490125000', 'Tempat, tanggal lahir' => 'Manado, 17 Agustus 2004'] as $label => $isi)
                            <div class="brd-baris">
                                <div class="min-w-0"><dt class="brd-redup text-[13px]">{{ $label }}</dt><dd class="font-semibold text-[16px] sm:text-[18px]">{{ $isi }}</dd></div>
                                <svg class="brd-cek size-7 shrink-0" style="--urut: {{ $loop->index }}" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="12" fill="var(--color-teal)"/><path d="m7 12.5 3.3 3.3L17 9" stroke="var(--color-white)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </div>
                        @endforeach
                    </dl>
                    <div class="mt-5 flex items-end justify-between gap-4">
                        <img src="{{ asset('img/panada-lencana.svg') }}" alt="" class="size-[84px] sm:size-[104px]">
                        <div class="w-[190px] text-center">
                            <svg viewBox="0 0 190 56" fill="none" class="w-full"><path class="brd-ttd" pathLength="1" d="M18 40c10-26 22-34 24-22S28 52 40 42s12-20 20-18-6 20 6 16 12-22 20-18-4 20 8 14 10-16 20-12 0 16 12 10 16-10 44-12" stroke="var(--color-navy)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <p class="brd-redup brd-garis pt-1.5 text-[13px]">Tanda tangan lulusan</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="relative max-w-[1240px] mx-auto px-4 sm:px-6 -mt-12 sm:-mt-16" aria-labelledby="judulCek">
        <div class="card rounded-3xl shadow-xl shadow-navy/10 p-6 sm:p-9">
            <div class="flex flex-wrap items-end gap-5 sm:gap-10">
                <div class="flex-[1_1_300px]">
                    <h2 id="judulCek" class="h2">Sampai mana ijazahku?</h2>
                    <p class="mt-2 text-body">Ketik NIM untuk melihat tahapnya. Tidak ada data pribadi yang ditampilkan.</p>
                </div>
                <form action="{{ route('cek-status') }}" method="GET" class="flex-[1_1_380px]">
                    <label for="nimCek" class="lbl">NIM</label>
                    <div class="flex flex-wrap gap-2.5">
                        <input id="nimCek" name="nim" class="field min-h-[56px] flex-[1_1_200px]" inputmode="numeric" autocomplete="off" placeholder="Contoh: 711490125000" required>
                        <button class="btn-primary min-h-[56px] flex-[1_0_auto] sm:flex-none px-7">Cek Status</button>
                    </div>
                </form>
            </div>
            <ol class="brd-tahap mt-8" aria-label="Urutan tahap ijazah">
                @foreach ($tahapan as $t)
                    <li>{{ $t }}</li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="max-w-[1240px] mx-auto px-4 sm:px-6 py-16 sm:py-24" aria-labelledby="judulLangkah">
        <h2 id="judulLangkah" class="font-serif font-bold text-[32px] sm:text-[44px] leading-[1.08]">Tiga langkah verifikasi draft</h2>
        <ol class="mt-9 sm:mt-12 grid md:grid-cols-3 gap-10 md:gap-8">
            <li class="lk-kartu">
                <div class="lk-bingkai rounded-3xl bg-teal-soft px-6 py-7"><svg class="lk-ilus w-full h-[116px]" viewBox="0 0 200 92" fill="none" aria-hidden="true">
                <rect x="62" y="4" width="76" height="84" rx="10" stroke="currentColor" stroke-width="2.5"/>
                <rect x="72" y="20" width="56" height="14" rx="4" stroke="currentColor" stroke-width="1.5" opacity=".5"/>
                <rect class="lk-ketik" x="76" y="25" width="40" height="4" rx="2" fill="currentColor"/>
                <rect x="72" y="42" width="56" height="14" rx="4" stroke="currentColor" stroke-width="1.5" opacity=".5"/>
                <rect class="lk-ketik lk-ketik-2" x="76" y="47" width="32" height="4" rx="2" fill="currentColor"/>
                <rect x="72" y="64" width="56" height="12" rx="4" fill="currentColor" opacity=".85"/>
                <g class="lk-pop"><circle cx="150" cy="22" r="12" fill="var(--color-lime)"/><path d="M144 22l4 4 8-8" stroke="var(--color-navy)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></g>
            </svg></div>
                <div class="mt-5 flex gap-4">
                    <span class="font-serif font-bold text-[40px] leading-none text-teal-ink" aria-hidden="true">1</span>
                    <div>
                        <h3 class="font-head font-bold text-[19px] leading-snug">Masuk dengan NIM dan tanggal lahir</h3>
                        <p class="mt-1.5 text-body">Siapkan KTP dan ijazah terakhir. Draft hanya bisa ditampilkan 2 kali dan selalu berwatermark NIM-mu.</p>
                    </div>
                </div>
            </li>
            <li class="lk-kartu">
                <div class="lk-bingkai rounded-3xl bg-teal-soft px-6 py-7"><svg class="lk-ilus w-full h-[116px]" viewBox="0 0 200 92" fill="none" aria-hidden="true">
                <rect x="50" y="4" width="100" height="84" rx="6" stroke="currentColor" stroke-width="2.5"/>
                <rect x="60" y="16" width="60" height="4" rx="2" fill="currentColor" opacity=".55"/>
                <rect x="60" y="28" width="70" height="4" rx="2" fill="currentColor" opacity=".55"/>
                <rect x="60" y="40" width="52" height="4" rx="2" fill="currentColor" opacity=".55"/>
                <g class="lk-pop"><circle cx="138" cy="30" r="8" fill="var(--color-lime)"/><path d="M134 30l3 3 5-5" stroke="var(--color-navy)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
                <path class="lk-ttd" d="M62 72c8-14 14-14 12 0s10-12 16-4 8 6 14-2 10 2 18-2" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M60 80h80" stroke="currentColor" stroke-width="1.5" opacity=".4"/>
            </svg></div>
                <div class="mt-5 flex gap-4">
                    <span class="font-serif font-bold text-[40px] leading-none text-teal-ink" aria-hidden="true">2</span>
                    <div>
                        <h3 class="font-head font-bold text-[19px] leading-snug">Periksa dan tanda tangani</h3>
                        <p class="mt-1.5 text-body">Cocokkan nama, NIM, serta tempat dan tanggal lahir. Tanda tangan di tiap data, centang pernyataan, isi email dan WhatsApp, unggah pas foto.</p>
                    </div>
                </div>
            </li>
            <li class="lk-kartu">
                <div class="lk-bingkai rounded-3xl bg-teal-soft px-6 py-7"><svg class="lk-ilus w-full h-[116px]" viewBox="0 0 200 92" fill="none" aria-hidden="true">
                <rect x="20" y="30" width="70" height="34" rx="6" stroke="currentColor" stroke-width="2.5"/>
                <path d="M30 30V18h50v12" stroke="currentColor" stroke-width="2.5"/>
                <g class="lk-kirim"><g class="lk-kertas">
                    <rect x="36" y="44" width="38" height="44" rx="3" fill="var(--color-card)" stroke="currentColor" stroke-width="2"/>
                    <rect x="42" y="50" width="12" height="12" fill="currentColor"/><rect x="45" y="53" width="6" height="6" fill="var(--color-card)"/>
                    <rect x="58" y="52" width="10" height="3" rx="1.5" fill="currentColor" opacity=".55"/><rect x="58" y="58" width="8" height="3" rx="1.5" fill="currentColor" opacity=".55"/>
                    <rect x="42" y="68" width="26" height="3" rx="1.5" fill="currentColor" opacity=".55"/>
                </g></g>
                <path d="M132 40l26-16 26 16v44h-52z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
                <rect x="150" y="62" width="16" height="22" stroke="currentColor" stroke-width="2"/>
                <g class="lk-pop"><circle cx="184" cy="20" r="10" fill="var(--color-lime)"/><path d="M179 20l3.5 3.5 6.5-6.5" stroke="var(--color-navy)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></g>
            </svg></div>
                <div class="mt-5 flex gap-4">
                    <span class="font-serif font-bold text-[40px] leading-none text-teal-ink" aria-hidden="true">3</span>
                    <div>
                        <h3 class="font-head font-bold text-[19px] leading-snug">Cetak lembar, serahkan ke jurusan</h3>
                        <p class="mt-1.5 text-body">Lembar verifikasi ber-QR diserahkan ke admin jurusan. Pantau tahap ijazahmu di halaman ini.</p>
                    </div>
                </div>
            </li>
        </ol>
    </section>

    <section class="bg-cream" aria-labelledby="judulKabar">
        <div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-16 sm:py-24 grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] gap-14 lg:gap-20">
            <div>
                <h2 class="font-serif font-bold text-[32px] sm:text-[44px] leading-[1.08] text-balance">Perjalanan {{ number_format($angka['lulusan'], 0, ',', '.') }} lulusan {{ $tahun }}</h2>
                <dl class="mt-8 space-y-7">
                    @foreach (['Sudah verifikasi draft' => $angka['dikirim'], 'Disetujui jurusan' => $angka['terverifikasi']] as $label => $n)
                        <div>
                            <div class="flex items-baseline justify-between gap-4">
                                <dt class="font-head font-bold">{{ $label }}</dt>
                                <dd class="text-body tabular-nums"><strong class="text-ink text-[20px]">{{ number_format($n, 0, ',', '.') }}</strong> orang, {{ $persen($n) }}%</dd>
                            </div>
                            <div class="mt-2.5 h-3 rounded-full bg-line overflow-hidden" aria-hidden="true"><div class="h-full rounded-full bg-teal" style="width: {{ $persen($n) }}%"></div></div>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-8 text-body max-w-[480px]">Data yang kamu periksa langsung dipakai untuk mencetak ijazah, tanpa disalin ulang.</p>
                <a href="{{ route('lulusan.masuk') }}" class="btn-navy mt-5 dark:border dark:border-line">Periksa draft sekarang</a>
            </div>

            <div>
                <h2 id="judulKabar" class="font-serif font-bold text-[32px] sm:text-[44px] leading-[1.08]">Pengumuman</h2>
                <ul class="mt-5 sm:mt-6 divide-y divide-line">
                    @foreach ($semuaGelombang as $g)
                        <li class="py-5 grid sm:grid-cols-[170px_minmax(0,1fr)] gap-x-6 gap-y-1">
                            <p class="text-[15px] font-semibold text-teal-ink">{{ Tanggal::indo($g->tanggal_sk ?? $g->tanggal_lulus) }}</p>
                            <div>
                                <h3 class="font-head font-bold text-[18px]">SK Yudisium {{ preg_replace('/^yudisium\s+/i', '', $g->nama) }} terbit</h3>
                                <p class="mt-0.5 text-body">{{ $g->lulusan()->count() }} lulusan.@if ($g->tanggal_wisuda) Wisuda {{ Tanggal::indo($g->tanggal_wisuda) }}.@endif @if ($g->is($gelombang) && $g->batas_verifikasi) Periksa draft paling lambat {{ Tanggal::indo($g->batas_verifikasi) }}.@endif</p>
                            </div>
                        </li>
                    @endforeach
                    <li class="py-5 grid sm:grid-cols-[170px_minmax(0,1fr)] gap-x-6 gap-y-1">
                        <p class="text-[15px] font-semibold text-teal-ink">Saat wisuda atau di loket</p>
                        <div>
                            <h3 class="font-head font-bold text-[18px]">Penyerahan ijazah</h3>
                            <p class="mt-0.5 text-body">Ijazah berstatus Siap diambil diserahkan saat wisuda atau di loket akademik, dengan tanda terima.</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    @if ($waLayanan = preg_replace('/\D/', '', (string) config('panada.wa_layanan')))
        {{-- Tombol WhatsApp mengambang: hubungi layanan Poltekkes Kemenkes Manado. --}}
        <a href="https://wa.me/{{ $waLayanan }}?text={{ rawurlencode('Halo Poltekkes Kemenkes Manado, saya ingin bertanya tentang layanan alumni/ijazah (PANADA).') }}"
           target="_blank" rel="noopener" aria-label="Hubungi WhatsApp Poltekkes Kemenkes Manado"
           class="fixed z-40 right-4 bottom-4 sm:right-6 sm:bottom-6 flex items-center gap-2 rounded-full bg-teal text-white shadow-lg pl-3 pr-4 min-h-[56px] no-underline hover:brightness-110 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-lime">
            <svg viewBox="0 0 32 32" class="size-8 shrink-0" fill="currentColor" aria-hidden="true"><path d="M16 3C9 3 3.3 8.6 3.3 15.6c0 2.3.6 4.5 1.8 6.4L3 29l7.2-1.9c1.8 1 3.8 1.5 5.8 1.5 7 0 12.7-5.6 12.7-12.6S23 3 16 3zm0 23.3c-1.9 0-3.7-.5-5.3-1.4l-.4-.2-4.3 1.1 1.1-4.2-.3-.4a10.4 10.4 0 0 1-1.6-5.6C5.2 9.8 10 5.1 16 5.1s10.8 4.7 10.8 10.5S22 26.3 16 26.3zm5.9-7.8c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7.1a8.6 8.6 0 0 1-4.3-3.7c-.3-.6.3-.5 1-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4s-1 1-1 2.5 1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 1.9.8 2.6.9 3.6.7.6-.1 1.9-.8 2.1-1.5.3-.7.3-1.3.2-1.5-.1-.1-.3-.2-.6-.3z"/></svg>
            <span class="font-head font-bold text-[15px] hidden sm:inline">WhatsApp Poltekkes</span>
        </a>
    @endif
</x-layouts::panada>
