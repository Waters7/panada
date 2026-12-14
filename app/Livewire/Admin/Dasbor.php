<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\Jurusan;
use App\Models\Prodi;
use App\Services\RekapDasbor;
use App\Support\MenuPetugas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Dasbor monitoring ijazah (Modul 6): kartu angka, sebaran tahap, rekap per prodi, daftar perhatian, ekspor. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Dasbor')]
class Dasbor extends KomponenPetugas
{
    #[Url]
    public ?int $tahun = null;

    #[Url]
    public ?int $gelombang = null;

    #[Url]
    public ?int $jurusan = null;

    #[Url]
    public ?int $prodi = null;

    public function mount(): void
    {
        // Tanpa hak dasbor (mis. admin tracer): arahkan ke menu pertama yang boleh dibuka.
        if (! $this->petugas()->can('dasbor.lihat')) {
            $pertama = collect(MenuPetugas::untuk($this->petugas()))->flatMap(fn ($g) => $g['item'])->first();
            $this->redirectRoute($pertama['rute'] ?? 'profile.edit');

            return;
        }
        $this->tahun ??= (int) (GelombangYudisium::max(DB::raw('YEAR(tanggal_lulus)')) ?: now()->year);
        $this->jurusan = $this->jurusanTerkunci() ?? $this->jurusan;
    }

    public function updatedJurusan(): void
    {
        $this->prodi = null;
    }

    public function updatedTahun(): void
    {
        $this->gelombang = null;
    }

    private function dasar()
    {
        return $this->lulusan()
            ->whereHas('gelombang', fn ($g) => $g->whereYear('tanggal_lulus', $this->tahun)
                ->when($this->gelombang, fn ($q) => $q->whereKey($this->gelombang)))
            ->when($this->jurusanTerkunci() ?? $this->jurusan, fn ($q, $j) => $q->whereHas('prodi', fn ($p) => $p->where('jurusan_id', $j)))
            ->when($this->prodi, fn ($q) => $q->where('prodi_id', $this->prodi));
    }

    /** Ekspor dasbor ke Excel untuk laporan pimpinan. */
    public function ekspor(RekapDasbor $rekap): StreamedResponse
    {
        $d = $rekap->hitung($this->dasar());
        $buku = new Spreadsheet;

        $s = $buku->getActiveSheet()->setTitle('Ringkasan');
        $s->fromArray([['Dasbor monitoring ijazah PANADA'], ['Filter', $this->keteranganFilter()], ['Dibuat', now()->format('d/m/Y H:i')], []]);
        $s->fromArray(collect($d['kartu'])->map(fn ($k) => [$k['label'], $k['n']])->all(), null, 'A5');
        $baris = 6 + count($d['kartu']);
        $s->setCellValue("A{$baris}", 'Sebaran tahap');
        $s->fromArray($d['sebaran']->map(fn ($r) => [$r[0]->label(), $r[1]])->all(), null, 'A'.($baris + 1));
        $s->getColumnDimension('A')->setWidth(32);

        $p = $buku->createSheet()->setTitle('Per prodi');
        $p->fromArray([['Program studi', 'Jurusan', 'Lulusan', 'Verifikasi draft', 'Disetujui jurusan', 'PIN terisi', 'Tercetak', 'Diterima', 'Bermasalah', 'Rata-rata hari lulus→diterima']]);
        $p->fromArray($d['rekapProdi']->map(fn ($r) => [
            $r['p']->nama_singkat, $r['p']->jurusan->nama, $r['n'], $r['kirim'], $r['setuju'], $r['pin'], $r['cetak'], $r['terima'], $r['masalah'], $r['rata_hari'],
        ])->all(), null, 'A2');
        $p->getColumnDimension('A')->setWidth(32);

        $m = $buku->createSheet()->setTitle('Perhatian');
        $m->fromArray([['Jenis', 'NIM', 'Nama', 'Program studi', 'Keterangan']]);
        $rows = [];
        foreach ($d['masalah'] as $x) {
            $rows[] = ['Bermasalah', $x->lulusan->nim, $x->lulusan->nama, $x->lulusan->prodi->nama_singkat, "{$x->kategori}: {$x->catatan}"];
        }
        foreach ($d['belumBukaLewatBatas'] as $x) {
            $rows[] = ['Belum buka draft lewat batas', $x->nim, $x->nama, $x->prodi->nama_singkat, 'Batas '.$x->gelombang->batas_verifikasi?->format('d/m/Y')];
        }
        foreach ($d['belumDiambil'] as $x) {
            $rows[] = ['Tercetak, belum diambil', $x->nim, $x->nama, $x->prodi->nama_singkat, 'Cetak terakhir '.Carbon::parse($x->terakhir_cetak)->format('d/m/Y')];
        }
        $m->fromArray($rows, null, 'A2');

        $nama = 'dasbor-panada-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(fn () => (new Xlsx($buku))->save('php://output'), $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function keteranganFilter(): string
    {
        return collect([
            "Tahun {$this->tahun}",
            $this->gelombang ? GelombangYudisium::find($this->gelombang)?->nama : 'semua gelombang',
            ($j = $this->jurusanTerkunci() ?? $this->jurusan) ? 'Jurusan '.Jurusan::find($j)?->nama : 'semua jurusan',
            $this->prodi ? Prodi::find($this->prodi)?->nama_singkat : 'semua prodi',
        ])->filter()->implode(' · ');
    }

    public function render()
    {
        $rekap = app(RekapDasbor::class);
        $jur = $this->jurusanTerkunci() ?? $this->jurusan;

        return view('livewire.admin.dasbor', $rekap->hitung($this->dasar()) + [
            'semuaGelombang' => GelombangYudisium::whereYear('tanggal_lulus', $this->tahun)->orderBy('tanggal_lulus')->get(),
            'semuaTahun' => GelombangYudisium::selectRaw('YEAR(tanggal_lulus) as t')->distinct()->orderByDesc('t')->pluck('t'),
            'semuaJurusan' => $this->daftarJurusan(),
            'semuaProdi' => Prodi::when($jur, fn ($q) => $q->where('jurusan_id', $jur))->orderBy('urutan')->get(),
            'terkunci' => $this->jurusanTerkunci() !== null,
            // Pengingat PIN tidak ikut filter tahun: justru periode sebelumnya yang perlu terlihat.
            'pengingat' => $this->pengingatPin(),
            'bisaIsiPin' => $this->petugas()->can('pin.isi'),
        ]);
    }
}
