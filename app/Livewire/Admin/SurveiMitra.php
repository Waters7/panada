<?php

namespace App\Livewire\Admin;

use App\Models\Pengaturan;
use App\Models\Prodi;
use App\Models\SurveiMitra as Survei;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Hasil survei kepuasan institusi mitra luar negeri: indeks, rekap, jawaban, ekspor, dan buka/tutup formulir. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Survei Mitra Luar Negeri')]
class SurveiMitra extends KomponenPetugas
{
    public const REKAP = ['kategori' => 'Kategori', 'negara' => 'Negara', 'institusi' => 'Institusi mitra', 'prodi' => 'Program studi', 'periode' => 'Tahun pengisian'];

    #[Url]
    public string $kategori = '';

    /** Tahun pengisian; 'semua' = seluruh tahun. Bawaan: tahun berjalan. */
    #[Url]
    public string $tahun = '';

    #[Url]
    public string $negara = '';

    #[Url]
    public string $prodi = '';

    #[Url]
    public string $menurut = 'negara';

    public function mount(): void
    {
        $this->tahun = $this->tahun ?: (string) Survei::tahunBerjalan();
    }

    public function ubahStatus(): void
    {
        abort_unless($this->petugas()->can('survei.kelola'), 403);
        $buka = ! Survei::dibuka();
        Pengaturan::simpan(Survei::KUNCI_BUKA, $buka ? '1' : null, $this->petugas()->id);
        activity()->causedBy($this->petugas())->log($buka ? 'Membuka survei mitra luar negeri' : 'Menutup survei mitra luar negeri');
        session()->flash('pesan', $buka ? 'Survei dibuka. Instansi sudah bisa mengisi lewat tautan atau QR.' : 'Survei ditutup.');
    }

    public function hapus(int $id): void
    {
        abort_unless($this->petugas()->can('survei.kelola'), 403);
        $s = Survei::findOrFail($id);
        activity()->causedBy($this->petugas())->withProperties($s->only(['id', 'institusi', 'negara', 'kategori']))->log('Menghapus jawaban survei mitra');
        $s->delete();
        session()->flash('pesan', 'Jawaban dihapus.');
    }

    /** Kunci pengelompokan: huruf besar/kecil dan spasi berlebih tidak membuat grup baru. */
    private static function samakan(string $teks): string
    {
        return mb_strtolower(Str::squish($teks));
    }

    /** @return Collection<int, Survei> */
    private function semua(): Collection
    {
        return Survei::untuk($this->petugas())->with('prodi:id,nama_singkat,urutan')->latest()->latest('id')->get();
    }

    private function saring(Collection $semua): Collection
    {
        return $semua
            ->when($this->kategori !== '', fn ($c) => $c->where('kategori', $this->kategori))
            ->when($this->tahun !== 'semua', fn ($c) => $c->filter(fn ($s) => $s->created_at->format('Y') === $this->tahun))
            ->when($this->negara !== '', fn ($c) => $c->filter(fn ($s) => self::samakan($s->negara) === $this->negara))
            ->when($this->prodi !== '', fn ($c) => $c->filter(fn ($s) => (string) ($s->prodi_id ?? 'beberapa') === $this->prodi))
            ->values();
    }

    /** @return Collection<int, array> */
    private function rekapMenurut(Collection $jawaban, string $menurut): Collection
    {
        $label = fn (Survei $s) => match ($menurut) {
            'kategori' => Survei::KATEGORI[$s->kategori][0],
            'institusi' => $s->institusi.' ('.$s->negara.')',
            'prodi' => $s->namaProdi(),
            'periode' => $s->created_at->format('Y'),
            default => $s->negara,
        };

        return $jawaban->groupBy(fn ($s) => self::samakan($label($s)))
            ->map(fn ($g) => ['label' => $label($g->first()), ...Survei::rekap($g)])
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    private function perButir(Collection $jawaban): Collection
    {
        return collect(Survei::BUTIR)->map(fn ($teks, $b) => ['no' => $b, 'label' => $teks[0], 'sebaran' => Survei::sebaran($jawaban, $b), ...Survei::indeks($jawaban, [$b])])->values();
    }

    public function ekspor(): StreamedResponse
    {
        $j = $this->saring($this->semua());
        $angka = fn (?float $x) => $x === null ? '–' : round($x, 1);
        $buku = new Spreadsheet;

        $r = Survei::rekap($j);
        $this->isi($buku->getActiveSheet()->setTitle('Ringkasan'), [
            ['Survei kepuasan institusi mitra luar negeri'],
            ['Dibuat', now()->format('d/m/Y H:i')],
            ['Saringan', implode(' · ', array_filter([
                $this->kategori !== '' ? Survei::KATEGORI[$this->kategori][0] ?? '' : 'semua kategori',
                $this->tahun !== 'semua' ? 'tahun '.$this->tahun : 'semua tahun',
                $this->negara !== '' ? $this->negara : 'semua negara',
                $this->prodi !== '' ? ($this->prodi === 'beberapa' ? 'beberapa prodi' : Prodi::find((int) $this->prodi)?->nama_singkat) : 'semua prodi',
            ]))],
            ['Jumlah jawaban', $r['n']],
            [],
            ['Ukuran', 'Indeks (%)', 'Jumlah skor valid', 'Jawaban valid'],
            ['Indeks Kepuasan (butir 1–11)', $angka($r['ik']['indeks']), $r['ik']['jumlah'], $r['ik']['valid']],
            ['Indeks Kepuasan Keseluruhan (butir 12)', $angka($r['keseluruhan']['indeks']), $r['keseluruhan']['jumlah'], $r['keseluruhan']['valid']],
        ]);
        $this->isi($buku->createSheet()->setTitle('Per indikator'), [
            ['No', 'Indikator', 'Jawaban valid', 'Rata-rata (1–5)', 'Indeks (%)'],
            ...$this->perButir($j)->map(fn ($b) => [$b['no'], $b['label'], $b['valid'], $b['rata'] === null ? '–' : round($b['rata'], 2), $angka($b['indeks'])])->all(),
        ]);
        foreach (self::REKAP as $k => $label) {
            $this->isi($buku->createSheet()->setTitle('Per '.Str::lower($label)), [
                [$label, 'Jawaban', 'Indeks Kepuasan (%)', 'Valid butir 1–11', 'Indeks Keseluruhan (%)', 'Valid butir 12'],
                ...$this->rekapMenurut($j, $k)->map(fn ($x) => [$x['label'], $x['n'], $angka($x['ik']['indeks']), $x['ik']['valid'], $angka($x['keseluruhan']['indeks']), $x['keseluruhan']['valid']])->all(),
            ]);
        }
        $this->isi($buku->createSheet()->setTitle('Jawaban'), [
            ['Tanggal', 'Kategori', 'Institusi', 'Negara', 'Responden', 'Jabatan', 'Email', 'Program studi', 'Periode/tahun mulai', 'Jumlah dinilai', 'Bahasa',
                ...array_map(fn ($b, $t) => "{$b}. {$t[0]}", array_keys(Survei::BUTIR), Survei::BUTIR), 'Keunggulan', 'Perlu ditingkatkan', 'Bersedia lagi', 'Saran'],
            ...$j->map(fn (Survei $s) => [
                $s->created_at->format('d/m/Y H:i'), Survei::KATEGORI[$s->kategori][0], $s->institusi, $s->negara, $s->responden, $s->jabatan, $s->email, $s->namaProdi(), $s->periode, $s->jumlah_dinilai, Survei::BAHASA[$s->bahasa][1],
                ...array_map(fn ($b) => $s->skor[$b] ?? '–', array_keys(Survei::BUTIR)), $s->keunggulan, $s->perlu_ditingkatkan, Survei::BERSEDIA[$s->bersedia][0], $s->saran,
            ])->all(),
        ]);
        $buku->setActiveSheetIndex(0);

        return response()->streamDownload(fn () => (new Xlsx($buku))->save('php://output'), 'survei-mitra-'.($this->tahun !== 'semua' ? (int) $this->tahun : 'semua').'-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Isi lembar; teks selalu ditulis sebagai teks karena berasal dari formulir publik (cegah "=RUMUS()"). */
    private function isi(Worksheet $s, array $baris): void
    {
        foreach (array_values($baris) as $i => $kolom) {
            foreach (array_values($kolom) as $k => $nilai) {
                if ($nilai !== null) {
                    $s->setCellValueExplicit([$k + 1, $i + 1], $nilai, is_string($nilai) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC);
                }
            }
        }
        $s->getDefaultColumnDimension()->setWidth(20);
        $s->getColumnDimension('A')->setWidth(36);
    }

    public function render()
    {
        if (! isset(self::REKAP[$this->menurut])) {
            $this->menurut = 'negara';
        }
        $semua = $this->semua();
        $jawaban = $this->saring($semua);

        return view('livewire.admin.survei-mitra', [
            'adaData' => $semua->isNotEmpty(),
            'jawaban' => $jawaban,
            'ringkas' => Survei::rekap($jawaban),
            'butir' => $this->perButir($jawaban),
            'rekap' => $this->rekapMenurut($jawaban, $this->menurut),
            'bersedia' => $jawaban->countBy('bersedia'),
            'perTahun' => $this->rekapMenurut($semua, 'periode'),
            'daftarTahun' => $semua->toBase()->map(fn ($s) => $s->created_at->format('Y'))->push((string) Survei::tahunBerjalan())->unique()->sortDesc()->values(),
            'daftarNegara' => $semua->mapWithKeys(fn ($s) => [self::samakan($s->negara) => $s->negara])->sort(),
            'daftarProdi' => $semua->sortBy(fn ($s) => $s->prodi?->urutan ?? 999)->mapWithKeys(fn ($s) => [(string) ($s->prodi_id ?? 'beberapa') => $s->namaProdi()]),
            'dibuka' => Survei::dibuka(),
            'kelola' => $this->petugas()->can('survei.kelola'),
        ]);
    }
}
