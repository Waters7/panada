/**
 * Panduan petugas (Alpine): x-data="panduanPetugas(daftar, rute, pengguna)". Isi dari App\Support\PanduanPetugas.
 * Langkah terakhir diingat per petugas di perangkat ini, jadi panduan berlanjut saat pindah halaman sampai ditutup.
 */
window.panduanPetugas = function (daftar, rute, pengguna) {
    const kunci = 'panada-panduan-' + pengguna;
    return {
        daftar, mode: 'tutup', aktif: null, ke: 0, ada: true, kiri: false, kotak: null, jam: null,
        init() {
            let s = null;
            try { s = JSON.parse(localStorage.getItem(kunci)); } catch (e) {}
            const p = s && daftar.find((d) => d.kunci === s.aktif);
            if (p) {
                this.aktif = p; this.ke = Math.min(Math.max(0, s.ke | 0), p.langkah.length - 1); this.mode = 'jalan';
                // Petugas menekan tombol yang membuka halaman langkah berikutnya: panduan ikut maju.
                const maju = p.langkah.findIndex((l, i) => i > this.ke && l.rute === rute && (l.lewat || i === this.ke + 1));
                if (p.langkah[this.ke].rute !== rute && maju > -1) this.ke = maju;
                this.simpan();
                this.$nextTick(() => this.sorot(true));
            }
            this.jam = setInterval(() => this.sorot(false), 300);
            this.ikut = () => this.sorot(false);
            addEventListener('scroll', this.ikut, { passive: true });
            addEventListener('resize', this.ikut);
        },
        destroy() { clearInterval(this.jam); removeEventListener('scroll', this.ikut); removeEventListener('resize', this.ikut); },
        get langkah() { return this.aktif ? this.aktif.langkah[this.ke] : null; },
        get disini() { return this.langkah && this.langkah.rute === rute; },
        get akhir() { return this.aktif && this.ke === this.aktif.langkah.length - 1; },
        simpan() {
            try {
                if (this.aktif) localStorage.setItem(kunci, JSON.stringify({ aktif: this.aktif.kunci, ke: this.ke }));
                else localStorage.removeItem(kunci);
            } catch (e) {}
        },
        buka() { if (!this.aktif) this.mode = 'pilih'; this.$nextTick(() => this.$refs.panel.focus()); },
        pilih(p) { this.aktif = p; this.mode = 'jalan'; this.pindah(0); },
        pindah(n) {
            this.ke = n; this.simpan();
            // Halaman lain dibuka langsung; halaman per lulusan menunggu petugas memilih lulusannya.
            if (!this.disini && !this.langkah.lewat) { location.href = this.langkah.url; return; }
            this.$nextTick(() => this.sorot(true));
        },
        lain() { this.aktif = null; this.ke = 0; this.kotak = null; this.mode = 'pilih'; this.simpan(); this.$nextTick(() => this.$refs.panel.focus()); },
        tutup() { this.aktif = null; this.ke = 0; this.kotak = null; this.mode = 'tutup'; this.simpan(); },
        sorot(gulir) {
            if (this.mode !== 'jalan' || !this.disini || !this.langkah.tunjuk) { this.kotak = null; this.ada = true; this.kiri = false; return; }
            const el = [...document.querySelectorAll('[data-panduan="' + this.langkah.tunjuk + '"]')].find((e) => e.getClientRects().length);
            this.ada = !!el;
            if (!el) { this.kotak = null; return; }
            if (gulir) {
                const r = el.getBoundingClientRect(), tinggi = r.height > innerHeight * .5;
                scrollTo({ top: scrollY + r.top - (tinggi || innerWidth < 640 ? 90 : (innerHeight - r.height) / 2), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            }
            const r = el.getBoundingClientRect();
            this.kotak = { left: r.left - 6 + 'px', top: r.top - 6 + 'px', width: r.width + 12 + 'px', height: r.height + 12 + 'px' };
            // Panel pindah ke kiri bila menutupi bagian kecil yang sedang ditunjuk.
            this.kiri = innerWidth >= 640 && r.left > innerWidth - 420 && r.bottom > innerHeight - 340;
        },
    };
};
