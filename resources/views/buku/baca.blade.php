<x-layouts::panada :title="$judul">
<div class="bg-navy-band text-white min-h-[calc(100vh-64px)]" x-data="bukuAlumni(@js($halaman), @js($saya))" x-on:keydown.window="tombol($event)">
    <div class="max-w-[1240px] mx-auto px-3 sm:px-6 py-4 space-y-4">
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('buku.rak') }}" class="btn btn-sm border border-white/40 text-white">‹ Rak buku</a>
            <h1 class="order-first sm:order-none w-full sm:w-auto sm:flex-1 font-serif font-bold text-[24px] sm:text-[28px]">{{ $judul }}</h1>
            <label for="cari" class="sr-only">Cari nama atau NIM</label>
            <input id="cari" x-model="cari" x-on:input.debounce.250ms="lompatCari()" class="flex-[1_1_180px] max-w-[280px] min-h-[44px] px-4 rounded-xl bg-white/10 border border-white/30 text-white placeholder:text-white/60 text-[16px]" placeholder="Cari nama atau NIM" autocomplete="off">
            <label for="urut" class="sr-only">Urutan</label>
            <select id="urut" class="min-h-[44px] px-3 rounded-xl bg-white/10 border border-white/30 text-white text-[15px]" onchange="location.search = '?urut=' + this.value">
                @foreach (\App\Services\BukuAlumniService::URUTAN as $k => $label)
                    <option value="{{ $k }}" class="text-ink" @selected($urut === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <a href="{{ ($gel ? route('buku.pdf.gelombang', [$tahun, $gel, 'urut' => $urut]) : route('buku.pdf', [$tahun, 'urut' => $urut])) }}" target="_blank" class="btn-lime btn-sm">Cetak buku</a>
        </div>
        <p x-show="cari && !ketemu" x-cloak class="text-[14px] text-lime" role="status">Nama atau NIM tidak ditemukan di buku ini.</p>

        <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="Penanda program studi">
            @foreach ($daftar_isi as $d)
                <button type="button" x-on:click="ke({{ $d['halaman'] - 1 }})"
                    :class="prodiAktif === @js($d['kunci']) ? 'bg-lime text-navy' : 'bg-white/10'"
                    :aria-current="prodiAktif === @js($d['kunci']) ? 'true' : 'false'"
                    class="shrink-0 min-h-[40px] px-3.5 rounded-full border border-white/25 text-[13px] font-head font-bold whitespace-nowrap">{{ $d['prodi'] }}</button>
            @endforeach
        </nav>

        <div class="relative mx-auto max-w-[1060px] [perspective:2400px]">
            <div x-ref="lembar" class="grid grid-cols-1 md:grid-cols-2 shadow-[0_24px_60px_rgba(0,0,0,.45)] rounded-md overflow-hidden touch-pan-y" tabindex="0"
                 aria-label="Halaman buku alumni, gunakan panah kiri dan kanan" x-on:pointerdown="sx = $event.clientX" x-on:pointerup="geser($event)"
                 x-on:click="const b = $event.target.closest('[data-ke]'); if (b) ke(Number(b.dataset.ke))">
                <template x-for="i in tampil" :key="i">
                    <div :class="!hp && i === idx ? 'md:border-r md:border-line' : ''">
                        <div class="bpage" :class="hal[i].jenis === 'sampul' ? 'bpage-sampul' : ''" x-html="render(i)"></div>
                    </div>
                </template>
            </div>
            <div x-ref="sampul" x-show="membuka" x-cloak class="absolute inset-y-0 right-0 w-full md:w-1/2 origin-left [transform-style:preserve-3d] pointer-events-none">
                <div class="bpage bpage-sampul" x-html="render(0)"></div>
            </div>
        </div>

        <div class="flex items-center justify-center gap-4 pb-2">
            <button type="button" x-on:click="ke(idx - langkah)" :disabled="idx <= 0" class="w-12 h-12 rounded-full border border-white/40 text-[22px] disabled:opacity-30" aria-label="Halaman sebelumnya">‹</button>
            <span class="text-[15px] text-white/80 min-w-[150px] text-center" x-text="label" aria-live="polite"></span>
            <button type="button" x-on:click="ke(idx + langkah)" :disabled="idx + langkah >= hal.length" class="w-12 h-12 rounded-full border border-white/40 text-[22px] disabled:opacity-30" aria-label="Halaman berikutnya">›</button>
        </div>
        <p class="text-[13px] text-white/60 text-center pb-6">Foto tampil setelah lulusan mengunggah pas foto. Alumni bisa menyembunyikan tanggal lahir dan emailnya di halaman Draft Ijazah.</p>

        @if ($tanpaFoto->isNotEmpty())
            <details class="card p-5 text-ink mb-8">
                <summary class="font-head font-bold cursor-pointer min-h-[44px] flex items-center">{{ $tanpaFoto->count() }} alumni belum mengunggah pas foto (tampil dengan inisial)</summary>
                <ul class="mt-3 grid sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-1 text-[14px]">
                    @foreach ($tanpaFoto as $l)
                        <li>{{ $l->nama }} <span class="text-muted">· {{ $l->nim }} · {{ $l->prodi->nama_singkat }}</span></li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
</div>

@push('skrip')
<script>
    function bukuAlumni(hal, saya) {
        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const judul = @js($judul);
        const sambutan = @js($sambutan);
        const direktur = @js($direktur);
        const pengelola = @js((bool) auth('web')->user()?->can('buku.kelola'));
        const logo = @js(asset('img/kemenkes-poltekkes.png'));
        const logoPanada = @js(asset('img/panada.svg'));
        const logoBib = @js(asset('img/slogan-bbb.png'));
        const tahunAkademik = @js($tahunAkademik);
        const gelombang = @js($gelombang);
        const ikon = @js(asset('img/panada-ikon.svg'));
        const tenang = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
        const mq = matchMedia('(max-width: 767px)');

        return {
            hal, idx: 1, hp: mq.matches, cari: '', ketemu: true, sx: null, membuka: false,
            init() {
                mq.addEventListener('change', () => { this.hp = mq.matches; this.rapikan(); });
                this.rapikan();
                if (saya) { const i = this.cariHal((a) => a.id === saya); if (i > 0) this.idx = i; this.rapikan(); }
                this.bukaSampul();
            },
            get langkah() { return this.hp ? 1 : 2; },
            get tampil() { return (this.hp ? [this.idx] : [this.idx, this.idx + 1]).filter((i) => i < this.hal.length); },
            get label() {
                const n = this.hal.length;
                return this.hp || this.idx + 1 >= n ? `Halaman ${this.idx + 1} dari ${n}` : `Halaman ${this.idx + 1}–${this.idx + 2} dari ${n}`;
            },
            get prodiAktif() { return this.tampil.map((i) => this.hal[i].kunci).find(Boolean) ?? null; },
            rapikan() { if (!this.hp && this.idx % 2 === 0) this.idx = Math.max(1, this.idx - 1); },
            cariHal(f) { return this.hal.findIndex((h) => h.alumni && h.alumni.some(f)); },
            async ke(to) {
                to = Math.max(this.hp ? 0 : 1, Math.min(this.hal.length - 1, to));
                if (!this.hp && to % 2 === 0) to = Math.max(1, to - 1);
                if (to === this.idx) return;
                const el = this.$refs.lembar, arah = to > this.idx ? -1 : 1;
                if (!tenang()) await el.animate([{ transform: 'rotateY(0)' }, { transform: `rotateY(${arah * 80}deg)`, opacity: .4 }], { duration: 170, easing: 'ease-in' }).finished;
                this.idx = to;
                await this.$nextTick();
                if (!tenang()) await el.animate([{ transform: `rotateY(${-arah * 80}deg)`, opacity: .4 }, { transform: 'rotateY(0)' }], { duration: 190, easing: 'ease-out' }).finished;
            },
            tombol(e) {
                if (['INPUT', 'SELECT', 'TEXTAREA'].includes(e.target.tagName)) return;
                if (e.key === 'ArrowRight') { e.preventDefault(); this.ke(this.idx + this.langkah); }
                if (e.key === 'ArrowLeft') { e.preventDefault(); this.ke(this.idx - this.langkah); }
            },
            geser(e) { if (this.sx === null) return; const dx = e.clientX - this.sx; this.sx = null; if (Math.abs(dx) > 50) this.ke(this.idx + (dx < 0 ? this.langkah : -this.langkah)); },
            cocok(a) { const q = this.cari.trim().toLowerCase(); return q !== '' && (a.nama.toLowerCase().includes(q) || a.nim.includes(q)); },
            lompatCari() {
                if (!this.cari.trim()) { this.ketemu = true; return; }
                const i = this.cariHal((a) => this.cocok(a));
                this.ketemu = i > 0;
                if (i > 0) this.ke(i);
            },
            bukaSampul() {
                if (tenang()) return;
                this.membuka = true;
                this.$nextTick(() => this.$refs.sampul.animate([{ transform: 'rotateY(0)' }, { transform: 'rotateY(-178deg)', opacity: .15 }], { duration: 900, easing: 'cubic-bezier(.5,.05,.3,1)', fill: 'forwards' })
                    .finished.then(() => { this.membuka = false; this.$refs.sampul.getAnimations().forEach((a) => a.cancel()); }));
            },
            kaki(no) {
                return `<div class="absolute left-[8cqw] right-[8cqw] bottom-[4.5cqw] flex justify-between text-[2.2cqw] bredup"><span>${esc(judul)} · Poltekkes Kemenkes Manado</span><span>${no}</span></div>`;
            },
            judulHal(t) { return `<p class="m-0 font-serif font-bold text-[7cqw]">${t}</p><div class="h-[0.6cqw] bgaris mt-[2cqw] mb-[4cqw]"></div>`; },
            render(i) {
                const h = this.hal[i], no = i + 1;
                if (!h) return '';
                if (h.jenis === 'sampul') return `<div class="absolute inset-0 flex flex-col items-center text-center px-[9cqw] pt-[16cqw] pb-[7cqw]">
                    <img src="${logo}" alt="Kemenkes Poltekkes Manado" class="w-[78cqw] h-auto">
                    <div class="h-[0.6cqw] w-[22cqw] bgaris mt-[12cqw]"></div>
                    <p class="m-0 mt-[7cqw] font-serif font-bold text-[11cqw] leading-none text-navy">Buku Alumni</p>
                    ${tahunAkademik ? `<p class="m-0 mt-[4cqw] font-head font-semibold text-[4cqw] bteks">Tahun Akademik ${esc(tahunAkademik)}</p>` : ''}
                    <p class="m-0 mt-[2.5cqw] font-serif font-bold text-[7cqw] leading-none text-teal">${esc(@js((string) $tahun))}</p>
                    ${gelombang ? `<p class="m-0 mt-[3cqw] font-head font-bold text-[3.6cqw] text-navy">${esc(gelombang)}</p>` : ''}
                    <div class="mt-auto w-full flex items-end justify-between gap-[4cqw]">
                        <div class="text-left"><p class="m-0 text-[2.2cqw] bredup">powered by</p><img src="${logoPanada}" alt="PANADA" class="h-[7cqw] w-auto mt-[0.8cqw]"></div>
                        <img src="${logoBib}" alt="Bergerak, Inovatif, Berdampak" class="h-[10cqw] w-auto"></div></div>`;
                if (h.jenis === 'sambutan') { const huruf = (sambutan || '').length > 1400 ? 'text-[2.1cqw] leading-snug' : (sambutan || '').length > 800 ? 'text-[2.35cqw] leading-normal' : 'text-[2.6cqw] leading-relaxed';
                    return `<div class="absolute inset-0 px-[9cqw] pt-[8cqw] pb-[10cqw] flex flex-col">${this.judulHal('Sambutan Direktur')}
                    <div class="flex-1 min-h-0 overflow-y-auto">
                    ${direktur.foto ? `<img src="${direktur.foto}" alt="Foto ${esc(direktur.nama)}" class="float-right w-[25cqw] aspect-[3/4] object-cover rounded-[1.2cqw] ml-[3.5cqw] mb-[2cqw]">` : ''}
                    <div class="${huruf} bteks whitespace-pre-line text-justify">${sambutan ? esc(sambutan) : (pengelola ? '<i class="text-muted">Teks sambutan belum diisi. Isi di halaman Buku Alumni → Pengaturan buku.</i>' : '')}</div></div>
                    <div class="pt-[3cqw] text-right"><p class="m-0 font-bold text-[2.8cqw] text-navy">${esc(direktur.nama ?? '')}</p><p class="m-0 text-[2.4cqw] bteks">${esc(direktur.jabatan)}</p></div>${this.kaki(no)}</div>`; }
                if (h.jenis === 'daftar_isi') { const rapat = h.isi.length > 9 ? 'py-[0.7cqw] text-[2.9cqw]' : 'py-[1.6cqw] text-[3.2cqw]';
                    return `<div class="absolute inset-0 px-[9cqw] pt-[8cqw] pb-[11cqw] flex flex-col">${this.judulHal('Daftar Isi')}<div class="flex-1 min-h-0 overflow-hidden">
                    ${h.isi.map((t, k) => `${k === 0 || h.isi[k - 1].gelombang !== t.gelombang ? `<p class="mt-[3cqw] mb-[0.5cqw] text-[2.4cqw] font-head font-bold uppercase tracking-wide text-teal">${esc(t.gelombang)}</p>` : ''}<button type="button" data-ke="${t.halaman - 1}" class="flex w-full items-baseline gap-[1.5cqw] ${rapat} text-left font-head font-semibold text-navy cursor-pointer">
                        <span>${esc(t.prodi)}</span><span class="flex-1 border-b-[0.3cqw] border-dotted border-muted"></span><span>${t.halaman}</span></button>`).join('')}</div>
                    <p class="mt-[3cqw] text-[2.4cqw] leading-snug bteks">Setiap program studi diurutkan menurut predikat kelulusan (Pujian, lalu Sangat Memuaskan, lalu lainnya), kemudian nama A sampai Z. Alumni dikelompokkan menurut gelombang wisuda.</p>${this.kaki(no)}</div>`; }
                if (h.jenis === 'penutup') return `<div class="absolute inset-0 flex items-center justify-center"><img src="${ikon}" alt="" class="w-[30cqw] opacity-50"></div>`;
                return `<div class="absolute inset-0 pt-[7cqw] px-[8cqw] pb-[10cqw] flex flex-col">
                    <div class="flex justify-between items-baseline gap-[2cqw] border-b-[0.6cqw] border-teal-bright pb-[1.5cqw]">
                        <span class="font-serif font-bold text-[4.6cqw]">${esc(h.prodi)}</span><span class="text-[2.4cqw] bredup text-right">${h.gelombang ? esc(h.gelombang) + '<br>' : ''}<b class="text-navy">${esc(h.wisuda ?? '')}</b><br>Jurusan ${esc(h.jurusan)}</span></div>
                    <div class="flex-1 min-h-0 grid grid-rows-2 gap-[3cqw] mt-[3cqw]">
                    ${h.alumni.map((a) => `<div class="bkartu min-h-0 overflow-hidden grid grid-cols-[21cqw_1fr] content-center gap-x-[4cqw] gap-y-[1.6cqw] p-[2.5cqw] rounded-[2cqw] ${this.cocok(a) || a.id === saya ? 'outline-[0.6cqw] outline-solid outline-lime' : ''}">
                        ${a.foto ? `<img src="${a.foto}" alt="Pas foto ${esc(a.nama)}" loading="lazy" class="w-full aspect-[3/4] object-cover rounded-[1.2cqw]">`
                                 : `<div class="bsiluet aspect-[3/4] rounded-[1.2cqw] flex items-center justify-center font-serif font-semibold text-[8cqw] text-navy" aria-hidden="true">${esc(a.inisial)}</div>`}
                        <div class="self-center text-[2.7cqw] leading-[1.45] bteks"><p class="m-0 mb-[1.2cqw] font-serif font-bold text-[4.2cqw] leading-tight text-navy">${esc(a.nama)}</p>
                        <b class="text-navy">NIM</b> ${esc(a.nim)}<br><b class="text-navy">Prodi</b> ${esc(a.prodi)}<br><b class="text-navy">Lahir</b> ${esc(a.lahir)}<br><b class="text-navy">Predikat</b> ${esc(a.predikat ?? '–')}<br><b class="text-navy">Email</b> <span class="break-all">${esc(a.email ?? '–')}</span></div>
                        <p class="col-span-2 m-0 pt-[1.4cqw] bpisah leading-snug bteks ${(a.judul || '').length > 150 ? 'text-[2.1cqw] line-clamp-5' : 'text-[2.4cqw] line-clamp-4'}" title="${esc(a.judul || '')}"><b class="text-navy not-italic">Judul KTI</b> <i>${esc(a.judul || '–')}</i></p></div>`).join('')}
                    </div>${this.kaki(no)}</div>`;
            },
        };
    }
</script>
@endpush
</x-layouts::panada>
