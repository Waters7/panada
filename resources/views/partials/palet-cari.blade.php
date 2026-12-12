{{--
  Cari cepat (Ctrl+K atau "/"): lompat ke menu, halaman yang baru dibuka, atau profil lulusan (NIM/nama).
  Halaman yang baru dibuka disimpan di localStorage perangkat ini (tanpa data pribadi selain judul halaman).
--}}
@php
    $daftarMenu = collect(\App\Support\MenuPetugas::untuk(auth('web')->user()))
        ->flatMap(fn ($g) => collect($g['item'])->map(fn ($m) => ['judul' => $m['label'], 'sub' => $g['judul'], 'kata' => $m['kata'], 'url' => route($m['rute'])]))
        ->values();
    $bolehLulusan = auth('web')->user()?->hasAnyRole(['super_admin', 'admin_direktorat', 'admin_jurusan']);
@endphp
<div x-data="paletCari(@js($daftarMenu), @js($bolehLulusan ? route('admin.cari') : null))"
     x-on:buka-cari.window="buka()" x-on:keydown.window="pintasan($event)">
    <template x-teleport="body">
        <div x-show="terbuka" x-cloak class="fixed inset-0 z-50 flex items-start justify-center p-3 sm:pt-[12vh] bg-navy-deep/60" x-on:click.self="tutup()" x-transition.opacity>
            <div class="w-full max-w-[600px] card shadow-2xl overflow-hidden" role="dialog" aria-modal="true" aria-label="Cari cepat" x-on:keydown.escape.prevent="tutup()">
                <div class="flex items-center gap-2 px-4 border-b border-line">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" class="text-muted shrink-0" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                    <label for="paletInput" class="sr-only">Cari menu atau lulusan</label>
                    <input id="paletInput" x-ref="input" x-model="kata" x-on:input.debounce.250ms="cariLulusan()" autocomplete="off"
                           x-on:keydown.arrow-down.prevent="gerak(1)" x-on:keydown.arrow-up.prevent="gerak(-1)" x-on:keydown.enter.prevent="pilih()"
                           class="flex-1 min-h-[56px] bg-transparent outline-none text-[16px]"
                           :placeholder="urlLulusan ? 'Ketik menu, NIM, atau nama lulusan…' : 'Ketik nama menu…'">
                    <button type="button" x-on:click="tutup()" class="min-h-[44px] px-2 text-[13px] text-muted underline">Tutup</button>
                </div>
                <div class="max-h-[60vh] overflow-y-auto p-2" role="listbox">
                    <template x-for="(k, ki) in kelompok()" :key="k.judul">
                        <div class="mb-1">
                            <p class="px-3 pt-2 pb-1 text-[12px] font-bold uppercase tracking-wider text-muted" x-text="k.judul"></p>
                            <template x-for="(h, hi) in k.isi" :key="h.url + hi">
                                <a :href="h.url" role="option" :aria-selected="indeks(ki, hi) === pilihan"
                                   x-on:mouseenter="pilihan = indeks(ki, hi)"
                                   class="flex flex-col justify-center min-h-[48px] px-3 rounded-xl"
                                   :class="indeks(ki, hi) === pilihan ? 'bg-teal text-white' : ''">
                                    <span class="font-semibold text-[15px]" x-text="h.judul"></span>
                                    <span class="text-[13px]" :class="indeks(ki, hi) === pilihan ? 'text-white/85' : 'text-muted'" x-text="h.sub"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <p x-show="memuat" class="px-3 py-3 text-[14px] text-muted">Mencari lulusan…</p>
                    <p x-show="!memuat && rata().length === 0" class="px-3 py-6 text-center text-[15px] text-muted">
                        Tidak ada yang cocok<span x-show="urlLulusan && kata.trim().length < 3">. Untuk lulusan, ketik minimal 3 huruf/angka</span>.
                    </p>
                </div>
                <p class="hidden sm:flex gap-4 px-4 py-2 border-t border-line text-[12px] text-muted">
                    <span><kbd class="font-sans">↑ ↓</kbd> pilih</span><span><kbd class="font-sans">Enter</kbd> buka</span><span><kbd class="font-sans">Esc</kbd> tutup</span><span class="ml-auto"><kbd class="font-sans">Ctrl K</kbd> atau <kbd class="font-sans">/</kbd> dari mana saja</span>
                </p>
            </div>
        </div>
    </template>
</div>
@once
@push('skrip')
<script>
    // Catat halaman petugas yang baru dibuka (judul + alamat), maksimal 6, untuk Cari cepat.
    (() => {
        try {
            const kunci = 'panada-baru', judul = document.title.split(' · ')[0];
            const daftar = JSON.parse(localStorage.getItem(kunci) || '[]').filter((h) => h.url !== location.pathname);
            daftar.unshift({ judul, sub: 'Baru dibuka', url: location.pathname });
            localStorage.setItem(kunci, JSON.stringify(daftar.slice(0, 6)));
        } catch (e) {}
    })();

    document.addEventListener('alpine:init', () => {
        Alpine.data('paletCari', (menu, urlLulusan) => ({
            terbuka: false, kata: '', lulusan: [], memuat: false, pilihan: 0, urlLulusan,
            buka() {
                this.terbuka = true; this.kata = ''; this.lulusan = []; this.pilihan = 0;
                this.$nextTick(() => this.$refs.input.focus());
            },
            tutup() { this.terbuka = false; },
            pintasan(e) {
                const ketik = ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) || e.target.isContentEditable;
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); this.terbuka ? this.tutup() : this.buka(); }
                else if (e.key === '/' && !ketik && !this.terbuka) { e.preventDefault(); this.buka(); }
            },
            baru() {
                try { return JSON.parse(localStorage.getItem('panada-baru') || '[]').filter((h) => h.url !== location.pathname).slice(0, 5); } catch (e) { return []; }
            },
            kelompok() {
                const q = this.kata.trim().toLowerCase();
                const cocok = (m) => !q || (m.judul + ' ' + m.sub + ' ' + (m.kata || '')).toLowerCase().includes(q);
                const k = [];
                if (!q && this.baru().length) k.push({ judul: 'Baru dibuka', isi: this.baru() });
                const mm = menu.filter(cocok);
                if (mm.length) k.push({ judul: 'Menu', isi: mm });
                if (this.lulusan.length) k.push({ judul: 'Lulusan', isi: this.lulusan });
                return k;
            },
            rata() { return this.kelompok().flatMap((k) => k.isi); },
            indeks(ki, hi) { const k = this.kelompok(); let n = 0; for (let i = 0; i < ki; i++) n += k[i].isi.length; return n + hi; },
            gerak(d) { const n = this.rata().length; if (n) this.pilihan = (this.pilihan + d + n) % n; },
            pilih() { const h = this.rata()[this.pilihan]; if (h) location.href = h.url; },
            async cariLulusan() {
                this.pilihan = 0;
                const q = this.kata.trim();
                if (!this.urlLulusan || q.length < 3) { this.lulusan = []; return; }
                this.memuat = true;
                try {
                    const r = await fetch(this.urlLulusan + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                    if (q === this.kata.trim()) this.lulusan = r.ok ? await r.json() : [];
                } catch (e) { this.lulusan = []; } finally { this.memuat = false; }
            },
        }));
    });
</script>
@endpush
@endonce
