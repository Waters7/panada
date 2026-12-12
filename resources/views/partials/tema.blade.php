{{--
  Satu sumber tema terang/gelap untuk semua layout (PANADA & Flux/settings).
  Pilihan disimpan di localStorage 'panada-tema' (gelap|terang); tanpa pilihan mengikuti sistem.
  Diterapkan ulang setiap pindah halaman lewat wire:navigate agar tidak berkedip/berganti sendiri.
--}}
<script>
    (() => {
        const terapkan = () => {
            const t = localStorage.getItem('panada-tema');
            const gelap = t ? t === 'gelap' : matchMedia('(prefers-color-scheme: dark)').matches;
            const d = document.documentElement;
            d.classList.toggle('dark', gelap);
            d.style.colorScheme = gelap ? 'dark' : 'light';
            d.classList.toggle('sb-ciut', localStorage.getItem('panada-sb') === 'ciut');
            // Selaraskan dengan Flux (halaman pengaturan) agar tidak menimpa tema.
            localStorage.setItem('flux.appearance', t ? (gelap ? 'dark' : 'light') : 'system');
        };
        terapkan();
        if (window.terapkanTema) return;
        window.terapkanTema = terapkan;
        window.aturTema = (pilihan) => {
            if (pilihan === 'sistem') localStorage.removeItem('panada-tema');
            else localStorage.setItem('panada-tema', pilihan);
            terapkan();
        };
        window.gantiTema = () => window.aturTema(document.documentElement.classList.contains('dark') ? 'terang' : 'gelap');
        document.addEventListener('livewire:navigating', (e) => e.detail?.onSwap?.(terapkan));
        document.addEventListener('livewire:navigated', terapkan);
        matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => localStorage.getItem('panada-tema') || terapkan());
        addEventListener('storage', (e) => e.key === 'panada-tema' && terapkan());
    })();
</script>
