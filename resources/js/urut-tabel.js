/**
 * Urutkan tabel di browser: klik (atau Enter/Spasi) judul kolom pada table.tbl → naik, klik lagi → turun.
 * Dilewati: tabel data-urut="server" (diurutkan Livewire), kolom th.no-sort, kolom tanpa teks (kotak centang),
 * dan kolom "No"/"Aksi". Angka, NIM, IPK "3,75", dan tanggal "13 Januari 2004" dibandingkan sesuai nilainya.
 * Urutan diterapkan ulang setelah Livewire memperbarui tabel.
 */
const BULAN = { januari: 1, februari: 2, maret: 3, april: 4, mei: 5, juni: 6, juli: 7, agustus: 8, september: 9, oktober: 10, november: 11, desember: 12 };
const kolator = new Intl.Collator('id', { numeric: true, sensitivity: 'base' });
const status = new Map(); // kunci tabel → { kolom, arah }

const bolehUrut = (th) => {
    const t = th.closest('table');
    if (!t || !t.classList.contains('tbl') || t.dataset.urut === 'server' || !th.closest('thead')) return false;
    if (th.classList.contains('no-sort') || th.querySelector('input,button,select')) return false;
    const teks = th.textContent.trim().toLowerCase();
    return teks !== '' && teks !== 'no' && teks !== 'aksi';
};

const kunciTabel = (t) => {
    const semua = [...document.querySelectorAll('table.tbl')];
    return location.pathname + '#' + semua.indexOf(t) + ':' + [...t.tHead?.rows[0]?.cells ?? []].map((c) => c.textContent.trim()).join('|');
};

const nilai = (sel) => {
    const s = (sel?.innerText ?? '').trim();
    if (s === '' || s === '—' || s === '-') return { kosong: true, s };
    const tgl = s.match(/(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})/);
    if (tgl && BULAN[tgl[2].toLowerCase()]) return { n: +tgl[3] * 10000 + BULAN[tgl[2].toLowerCase()] * 100 + +tgl[1], s };
    if (/^-?\d+([.,]\d+)?\s*%?$/.test(s) && s.replace(/\D/g, '').length < 10) return { n: parseFloat(s.replace(',', '.')), s };
    return { s };
};

const urutkan = (t, kolom, arah) => {
    const body = t.tBodies[0];
    if (!body) return;
    const baris = [...body.rows];
    if (baris.length < 2 || baris.some((b) => b.cells.length === 1 && b.cells[0].colSpan > 1)) return; // baris "kosong"
    const k = arah === 'desc' ? -1 : 1;
    baris
        .map((b, i) => ({ b, i, v: nilai(b.cells[kolom]) }))
        .sort((a, c) => {
            if (a.v.kosong !== c.v.kosong) return a.v.kosong ? 1 : -1;
            const d = a.v.n !== undefined && c.v.n !== undefined ? a.v.n - c.v.n : kolator.compare(a.v.s, c.v.s);
            return d * k || a.i - c.i;
        })
        .forEach(({ b }) => body.appendChild(b));
    [...t.tHead.rows[0].cells].forEach((c, i) => {
        if (bolehUrut(c)) c.setAttribute('aria-sort', i === kolom ? (arah === 'desc' ? 'descending' : 'ascending') : 'none');
    });
};

const siapkan = () => {
    document.querySelectorAll('table.tbl:not([data-urut="server"]) thead th').forEach((th) => {
        if (bolehUrut(th) && !th.hasAttribute('tabindex')) {
            th.setAttribute('tabindex', '0');
            th.setAttribute('aria-sort', th.getAttribute('aria-sort') ?? 'none');
            th.title = 'Klik untuk mengurutkan';
        }
    });
    document.querySelectorAll('table.tbl:not([data-urut="server"])').forEach((t) => {
        const s = status.get(kunciTabel(t));
        if (s) urutkan(t, s.kolom, s.arah);
    });
};

const pilih = (th) => {
    if (!bolehUrut(th)) return;
    const t = th.closest('table');
    const kolom = th.cellIndex;
    const kunci = kunciTabel(t);
    const lama = status.get(kunci);
    const arah = lama && lama.kolom === kolom && lama.arah === 'asc' ? 'desc' : 'asc';
    status.set(kunci, { kolom, arah });
    urutkan(t, kolom, arah);
};

document.addEventListener('click', (e) => {
    const th = e.target.closest('th');
    if (th) pilih(th);
});
document.addEventListener('keydown', (e) => {
    const th = e.target.closest?.('th');
    if (th && (e.key === 'Enter' || e.key === ' ')) {
        e.preventDefault();
        pilih(th);
    }
});
document.addEventListener('DOMContentLoaded', siapkan);
document.addEventListener('livewire:navigated', siapkan);
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ succeed }) => succeed(() => queueMicrotask(() => requestAnimationFrame(siapkan))));
});
