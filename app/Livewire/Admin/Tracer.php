<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Models\TracerImport;
use App\Models\TracerJawaban;
use App\Services\PengingatTracer;
use App\Services\RekapTracer;
use App\Services\RekapTracerExcel;
use App\Services\TracerImporter;
use App\Support\Normalisasi;
use App\Support\TahunAktif;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

/** Tracer study (SPEC Modul 3): impor ekspor, rekap, belum mengisi + pengingat, antrean konfirmasi. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Tracer Study')]
class Tracer extends KomponenPetugas
{
    use WithFileUploads;

    #[Url]
    public string $tab = 'rekap';

    #[Url]
    public ?int $tahun = null;

    #[Url(as: 'impor')]
    public ?int $imporId = null;

    #[Url(as: 'prodi')]
    public ?int $prodiId = null;

    #[Url]
    public string $cari = '';

    /** '' semua | wa | email | tanpa (tanpa kontak) */
    #[Url]
    public string $kontak = '';

    /** Kelompok angkatan yang dibuka di tab konfirmasi: tahun, atau 'lain' (NIM tidak sesuai format). */
    #[Url]
    public string $angkatan = '';

    public $berkas;

    public string $cakupan = '';

    public array $templat = [];

    /** @var array<int, string> NIM manual untuk jawaban yang belum cocok */
    public array $nimManual = [];

    public function mount(PengingatTracer $p): void
    {
        $this->tahun ??= TahunAktif::ambil();
        $this->templat = $p->templat();
    }

    private function imporTerpilih(): ?TracerImport
    {
        return ($this->imporId ? TracerImport::find($this->imporId) : null) ?? TracerImport::terbaru();
    }

    public function unggah(TracerImporter $importer): void
    {
        $this->validate([
            'berkas' => ['required', 'file', 'max:20480', 'extensions:xls,html,htm'],
            'cakupan' => ['nullable', 'date', 'before_or_equal:today'],
        ], ['berkas.extensions' => 'Unggah berkas ekspor tracer (.xls).']);

        try {
            $impor = $importer->impor($this->berkas->getRealPath(), $this->berkas->getClientOriginalName(), $this->petugas(), $this->cakupan ?: null);
        } catch (\RuntimeException $e) {
            $this->addError('berkas', $e->getMessage());

            return;
        }
        $this->reset('berkas', 'cakupan', 'imporId');
        $j = $impor->jawaban();
        session()->flash('pesan', sprintf(
            'Impor %s: %d baris, %d cocok lewat NIM, %d perlu konfirmasi, %d belum cocok.',
            $impor->nama_berkas, $impor->jumlah_baris,
            (clone $j)->whereIn('cara_cocok', ['nim', 'nim_bersih'])->count(),
            (clone $j)->where('perlu_konfirmasi', true)->count(),
            (clone $j)->whereNull('lulusan_id')->count(),
        ));
        $this->tab = 'rekap';
    }

    public function konfirmasi(int $id, bool $benar): void
    {
        $j = TracerJawaban::where('perlu_konfirmasi', true)->findOrFail($id);
        $j->update($benar ? ['perlu_konfirmasi' => false] : ['perlu_konfirmasi' => false, 'lulusan_id' => null, 'cara_cocok' => null]);
        session()->flash('pesan', $benar ? "Jawaban {$j->nama_mentah} dihitung." : "Jawaban {$j->nama_mentah} dilepas dari lulusan.");
    }

    public function cocokkanManual(int $id): void
    {
        $j = TracerJawaban::whereNull('lulusan_id')->findOrFail($id);
        $l = Lulusan::where('nim', Normalisasi::nim($this->nimManual[$id] ?? ''))->first();
        if (! $l) {
            $this->addError("nimManual.{$id}", 'NIM tidak ditemukan di daftar lulusan.');

            return;
        }
        $j->update(['lulusan_id' => $l->id, 'cara_cocok' => 'manual', 'perlu_konfirmasi' => false]);
        unset($this->nimManual[$id]);
        session()->flash('pesan', "Jawaban {$j->nama_mentah} dicocokkan ke {$l->nama} ({$l->nim}).");
    }

    public function bukaAngkatan(string $kunci): void
    {
        $this->angkatan = $this->angkatan === $kunci ? '' : $kunci;
        $this->nimManual = [];
        $this->resetErrorBag();
    }

    public function simpanTemplat(PengingatTracer $p): void
    {
        $this->validate([
            'templat.wa' => ['required', 'string', 'max:1000'],
            'templat.email_subjek' => ['required', 'string', 'max:150'],
            'templat.email' => ['required', 'string', 'max:3000'],
        ]);
        $p->simpanTemplat($this->templat);
        session()->flash('pesan', 'Templat pesan disimpan.');
    }

    public function catatWa(int $lulusanId, PengingatTracer $p): void
    {
        $p->catatManual(Lulusan::findOrFail($lulusanId));
    }

    public function kirimMassal(string $kanal, PengingatTracer $p, RekapTracer $rekap): void
    {
        abort_unless(config('panada.tracer.kirim_massal') && in_array($kanal, ['wa', 'email'], true), 404);
        if ($kanal === 'wa' && ! config('panada.wa.gateway')) {
            session()->flash('pesan', 'Gateway WA belum diatur (PANADA_WA_GATEWAY). Pakai tombol WA per lulusan.');

            return;
        }
        $hasil = $p->antrekan($kanal, $rekap->belumMengisi($this->tahun, $this->imporTerpilih(), $this->prodiId));
        session()->flash('pesan', sprintf('%d pengingat %s masuk antrean; %d dilewati karena kontak tidak valid.',
            $hasil['antre'], $kanal === 'wa' ? 'WA' : 'email', $hasil['dilewati']));
    }

    public function unduh(RekapTracer $rekap, RekapTracerExcel $excel)
    {
        $impor = $this->imporTerpilih();
        $buku = $excel->buat($rekap->hitung($this->tahun, $impor), $rekap->belumMengisi($this->tahun, $impor));
        $nama = "rekap-tracer-{$this->tahun}".($impor ? '-per-'.$impor->cakupan_per->format('d-m-Y') : '').'.xlsx';

        return response()->streamDownload(fn () => $excel->simpanKe($buku, 'php://output'), $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Lulusan belum mengisi sesuai saringan prodi, kontak, dan pencarian di tab Belum mengisi. */
    private function belumTersaring(RekapTracer $rekap): Collection
    {
        $kata = mb_strtolower(trim($this->cari));

        return $rekap->belumMengisi($this->tahun, $this->imporTerpilih(), $this->prodiId)
            ->filter(fn ($x) => ($kata === '' || str_contains(mb_strtolower($x['lulusan']->nama), $kata) || str_contains($x['lulusan']->nim, $kata))
                && match ($this->kontak) {
                    'wa' => (bool) $x['wa'],
                    'email' => (bool) $x['email'],
                    'tanpa' => ! $x['wa'] && ! $x['email'],
                    default => true,
                })->values();
    }

    public function unduhBelum(RekapTracer $rekap, RekapTracerExcel $excel)
    {
        $impor = $this->imporTerpilih();
        $buku = $excel->belum($this->belumTersaring($rekap));
        $nama = "belum-mengisi-tracer-{$this->tahun}".($impor ? '-per-'.$impor->cakupan_per->format('d-m-Y') : '').'.xlsx';

        return response()->streamDownload(fn () => $excel->simpanKe($buku, 'php://output'), $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function render(RekapTracer $rekap, PengingatTracer $p)
    {
        $impor = $this->imporTerpilih();
        $data = ['impor' => $impor, 'semuaImpor' => TracerImport::with('petugas')->orderByDesc('cakupan_per')->orderByDesc('id')->get()];
        $data['semuaTahun'] = GelombangYudisium::selectRaw('distinct YEAR(tanggal_lulus) as t')->orderByDesc('t')->pluck('t');

        $data['rekap'] = $rekap->hitung($this->tahun, $impor);
        if ($this->tab === 'rekap') {
            $data['tren'] = $rekap->tren($this->tahun);
            $data['sebelum'] = $impor?->sebelumnya();
            $data['isiLama'] = $data['sebelum'] ? collect($rekap->hitung($this->tahun, $data['sebelum'])['baris'])->mapWithKeys(fn ($b) => [$b['jurusan'].'|'.$b['prodi'] => $b['isi_ya']]) : null;
        }
        if ($this->tab === 'belum') {
            $data['belum'] = $this->belumTersaring($rekap)
                ->map(fn ($x) => $x + ['tautan' => $x['wa_valid'] ? $p->tautanWa($x['lulusan'], $x['wa']) : null]);
            $data['kirimMassal'] = (bool) config('panada.tracer.kirim_massal');
            $data['semuaProdi'] = Prodi::orderBy('urutan')->get();
            $data['gateway'] = (bool) config('panada.wa.gateway');
        }
        if ($this->tab === 'konfirmasi' && $impor) {
            $data['antre'] = TracerJawaban::with('lulusan.prodi', 'lulusan.gelombang')->where('tracer_import_id', $impor->id)->where('perlu_konfirmasi', true)->get()
                ->groupBy(fn ($j) => Normalisasi::angkatan($j->lulusan->nim) ?? 'lain')
                ->sortByDesc(fn ($isi, $kunci) => (int) $kunci);
            $data['takCocok'] = TracerJawaban::where('tracer_import_id', $impor->id)->whereNull('lulusan_id')->where('ada_jawaban', true)->orderBy('prodi_mentah')->orderBy('nama_mentah')->get()
                ->groupBy(fn ($j) => Normalisasi::angkatan($j->nim_mentah) ?? 'lain')
                ->sortByDesc(fn ($isi, $kunci) => (int) $kunci);
        }

        return view('livewire.admin.tracer', $data);
    }
}
