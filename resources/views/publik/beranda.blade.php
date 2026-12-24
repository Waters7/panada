<x-layouts::panada>
    <section class="bg-cream border-b border-line">
        <div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-12 sm:py-16 grid md:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] gap-10 items-center">
            <div>
                <p class="font-head font-bold text-teal-ink text-[15px] mb-4">Portal Alumni dan Data Akademik · Poltekkes Kemenkes Manado</p>
                <h1 class="font-serif font-bold text-[40px] sm:text-[52px] leading-[1.05]">Selamat, Lulusan {{ $tahun }}. Pastikan ijazahmu benar sejak draft.</h1>
                <p class="mt-5 text-[17px] sm:text-[18px] text-body max-w-[620px]">Periksa nama, NIM, serta tempat dan tanggal lahir di draft ijazah, lalu pantau tahap ijazahmu sampai siap diambil. Semua dari HP, cukup dengan NIM dan tanggal lahir.</p>
                <div class="mt-7 grid sm:flex sm:flex-wrap gap-3">
                    <a href="{{ route('lulusan.masuk') }}" class="btn-primary min-h-[56px]">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/><path d="m9 15 2 2 4-4"/></svg>
                        Cek Draft Ijazah
                    </a>
                    <a href="{{ route('cek-status') }}" class="btn-outline min-h-[56px]">Cek Status Ijazah</a>
                </div>
                <p class="mt-4 text-[15px] text-body">Tidak bisa masuk atau ada kendala lain? <a href="{{ route('bantuan') }}" class="underline font-bold text-teal-ink">Minta bantuan di sini</a>.</p>
                @if ($gelombang)
                    <div class="mt-7 inline-flex flex-wrap items-center gap-3 card px-4 py-3">
                        <span class="pill bg-lime text-navy">{{ $gelombang->nama }}</span>
                        <span class="text-[15px] text-body">
                            SK Yudisium {{ $gelombang->nama }}
                            @if ($gelombang->tanggal_sk) terbit {{ \App\Support\Tanggal::indo($gelombang->tanggal_sk) }} @endif
                            · draft ijazah sudah bisa diperiksa
                            @if ($gelombang->batas_verifikasi) sampai {{ \App\Support\Tanggal::indo($gelombang->batas_verifikasi) }} @endif
                        </span>
                    </div>
                @endif
            </div>
            <div class="flex justify-center"><img src="{{ asset('img/panada-lencana.svg') }}" alt="Lencana PANADA: kue panada dan toga" class="w-full max-w-[380px] h-auto"></div>
        </div>
    </section>

    <section class="max-w-[1240px] mx-auto px-4 sm:px-6 pt-12">
        <div class="card p-5 sm:p-8">
            <div class="flex flex-wrap items-end gap-4 sm:gap-8">
                <div class="flex-[1_1_320px]">
                    <h2 class="h2">Sampai mana ijazahku?</h2>
                    <p class="mt-2 text-body">Ketik NIM untuk melihat tahapnya. Tidak ada data pribadi yang ditampilkan.</p>
                </div>
                <form action="{{ route('cek-status') }}" method="GET" class="flex-[1_1_380px] flex flex-wrap gap-2.5">
                    <label for="nimCek" class="sr-only">NIM</label>
                    <input id="nimCek" name="nim" class="field flex-[1_1_200px]" inputmode="numeric" autocomplete="off" placeholder="Contoh: 711490125001" required>
                    <button class="btn-navy">Cek Status</button>
                </form>
            </div>
        </div>
    </section>

    <section class="max-w-[1240px] mx-auto px-4 sm:px-6 py-12">
        <h2 class="h2 mb-3">Tiga langkah verifikasi draft</h2>
        <div class="h-1.5 rounded-full bg-line overflow-hidden mb-6" aria-hidden="true"><div class="lk-maju h-full bg-teal"></div></div>
        <div class="grid md:grid-cols-3 gap-4">
            <div class="card p-6 lk-kartu"><svg class="lk-ilus w-full h-[92px] mb-3" viewBox="0 0 200 92" fill="none" aria-hidden="true">
                <rect x="62" y="4" width="76" height="84" rx="10" stroke="currentColor" stroke-width="2.5"/>
                <rect x="72" y="20" width="56" height="14" rx="4" stroke="currentColor" stroke-width="1.5" opacity=".5"/>
                <rect class="lk-ketik" x="76" y="25" width="40" height="4" rx="2" fill="currentColor"/>
                <rect x="72" y="42" width="56" height="14" rx="4" stroke="currentColor" stroke-width="1.5" opacity=".5"/>
                <rect class="lk-ketik lk-ketik-2" x="76" y="47" width="32" height="4" rx="2" fill="currentColor"/>
                <rect x="72" y="64" width="56" height="12" rx="4" fill="currentColor" opacity=".85"/>
                <g class="lk-pop"><circle cx="150" cy="22" r="12" fill="var(--color-lime)"/><path d="M144 22l4 4 8-8" stroke="var(--color-navy)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></g>
            </svg><div class="font-serif font-bold text-[44px] leading-none text-teal">1</div><h3 class="mt-3 mb-2 font-head font-bold text-[20px]">Masuk dengan NIM dan tanggal lahir</h3><p class="text-body">Siapkan KTP dan ijazah terakhir. Draft hanya bisa ditampilkan 2 kali dan selalu berwatermark NIM-mu.</p></div>
            <div class="card p-6 lk-kartu"><svg class="lk-ilus w-full h-[92px] mb-3" viewBox="0 0 200 92" fill="none" aria-hidden="true">
                <rect x="50" y="4" width="100" height="84" rx="6" stroke="currentColor" stroke-width="2.5"/>
                <rect x="60" y="16" width="60" height="4" rx="2" fill="currentColor" opacity=".55"/>
                <rect x="60" y="28" width="70" height="4" rx="2" fill="currentColor" opacity=".55"/>
                <rect x="60" y="40" width="52" height="4" rx="2" fill="currentColor" opacity=".55"/>
                <g class="lk-pop"><circle cx="138" cy="30" r="8" fill="var(--color-lime)"/><path d="M134 30l3 3 5-5" stroke="var(--color-navy)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></g>
                <path class="lk-ttd" d="M62 72c8-14 14-14 12 0s10-12 16-4 8 6 14-2 10 2 18-2" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M60 80h80" stroke="currentColor" stroke-width="1.5" opacity=".4"/>
            </svg><div class="font-serif font-bold text-[44px] leading-none text-teal">2</div><h3 class="mt-3 mb-2 font-head font-bold text-[20px]">Periksa dan tanda tangani</h3><p class="text-body">Cocokkan nama, NIM, serta tempat dan tanggal lahir. Tanda tangan di tiap data, centang pernyataan, isi email dan WhatsApp, unggah pas foto.</p></div>
            <div class="card p-6 lk-kartu"><svg class="lk-ilus w-full h-[92px] mb-3" viewBox="0 0 200 92" fill="none" aria-hidden="true">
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
            </svg><div class="font-serif font-bold text-[44px] leading-none text-teal">3</div><h3 class="mt-3 mb-2 font-head font-bold text-[20px]">Cetak lembar, serahkan ke jurusan</h3><p class="text-body">Lembar verifikasi ber-QR diserahkan ke admin jurusan. Pantau tahap ijazahmu di halaman ini.</p></div>
        </div>
    </section>

    <section class="bg-navy-band text-white">
        <div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-12 grid lg:grid-cols-2 gap-8 items-center">
            <div>
                <p class="font-head font-bold text-lime text-[15px] mb-2">Lulusan {{ $tahun }} · data langsung dari PANADA</p>
                <h2 class="font-serif font-bold text-[32px] sm:text-[38px] leading-[1.1]">Draft yang benar hari ini, ijazah yang benar nanti.</h2>
                <p class="mt-3 text-[17px] text-white/85">Setiap data yang kamu periksa langsung dipakai untuk cetak ijazah, tanpa salin-tempel Excel.</p>
                <a href="{{ route('lulusan.masuk') }}" class="btn-lime mt-6">Periksa Draft Sekarang</a>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-2xl bg-white/10 p-4 sm:p-5"><div class="font-serif font-bold text-[34px] sm:text-[44px]">{{ $angka['lulusan'] }}</div><div class="text-[14px] text-white/80">lulusan {{ $tahun }}</div></div>
                <div class="rounded-2xl bg-white/10 p-4 sm:p-5"><div class="font-serif font-bold text-[34px] sm:text-[44px]">{{ $angka['dikirim'] }}</div><div class="text-[14px] text-white/80">sudah verifikasi draft</div></div>
                <div class="rounded-2xl bg-white/10 p-4 sm:p-5"><div class="font-serif font-bold text-[34px] sm:text-[44px] text-lime">{{ $angka['lulusan'] ? round($angka['terverifikasi'] / $angka['lulusan'] * 100) : 0 }}%</div><div class="text-[14px] text-white/80">disetujui jurusan</div></div>
            </div>
        </div>
    </section>

    @if (\App\Models\SurveiMitra::dibuka())
        <section class="max-w-[1240px] mx-auto px-4 sm:px-6 pt-12" aria-labelledby="surveiMitra">
            <div class="card p-5 sm:p-8 flex flex-wrap items-center gap-5 sm:gap-8">
                <figure class="mx-auto sm:mx-0 text-center">
                    <img src="{{ \App\Support\Qr::dataUri(route('survei-mitra'), 180) }}" alt="QR menuju survei institusi mitra" class="w-[180px] h-[180px] bg-white rounded-xl p-2">
                    <figcaption class="mt-2 text-[14px] text-muted">Pindai <span lang="en">/ Scan</span></figcaption>
                </figure>
                <div class="flex-[1_1_320px] space-y-4">
                    <div>
                        <h2 id="surveiMitra" class="h2">Survei institusi mitra</h2>
                    <p class="mt-2 text-body">Untuk institusi luar negeri yang menerima mahasiswa magang atau mempekerjakan lulusan kami. Tanpa akun.</p>
                    <p lang="en" class="mt-1 text-body">For overseas institutions hosting our interns or employing our graduates. No account needed.</p>
                    </div>
                    <div class="grid sm:flex sm:flex-wrap gap-2.5">
                    <a href="{{ route('survei-mitra') }}" lang="en" class="btn-primary">Take the survey</a>
                        <a href="{{ route('survei-mitra', ['bahasa' => 'ja']) }}" lang="ja" class="btn-outline">日本語</a>
                    <a href="{{ route('survei-mitra', ['bahasa' => 'id']) }}" class="btn-outline">Indonesia</a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <section class="max-w-[1240px] mx-auto px-4 sm:px-6 py-12">
        <h2 class="h2 mb-5">Pengumuman</h2>
        <div class="grid md:grid-cols-3 gap-4">
            @foreach ($semuaGelombang as $g)
                <article class="card p-5">
                    <p class="text-[14px] font-semibold text-teal-ink">{{ \App\Support\Tanggal::indo($g->tanggal_sk ?? $g->tanggal_lulus) }}</p>
                    <h3 class="mt-1.5 mb-1 font-head font-bold text-[18px]">SK Yudisium {{ $g->nama }} terbit</h3>
                    <p class="text-body text-[15px]">{{ $g->lulusan()->count() }} lulusan. @if ($g->tanggal_wisuda) Wisuda {{ \App\Support\Tanggal::indo($g->tanggal_wisuda) }}. @endif</p>
                </article>
            @endforeach
            <article class="card p-5"><p class="text-[14px] font-semibold text-teal-ink">Saat wisuda atau di loket</p><h3 class="mt-1.5 mb-1 font-head font-bold text-[18px]">Penyerahan ijazah</h3><p class="text-body text-[15px]">Ijazah yang berstatus Siap diambil diserahkan saat wisuda atau di loket akademik, dengan tanda terima.</p></article>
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
