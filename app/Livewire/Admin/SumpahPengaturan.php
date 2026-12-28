<?php

namespace App\Livewire\Admin;

use App\Models\GelombangYudisium;
use App\Models\Penandatangan;
use App\Models\Prodi;
use App\Services\FormatSumprof;
use App\Services\SumpahNaskahPdf;
use App\Support\TahunAktif;
use App\Support\TandaTangan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

/** Sumpah Profesi → Pengaturan format: isian naskah sumprof milik satu gelombang (rohaniwan, saksi OP, tanda tangan, tanggal & nomor surat). */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Format Sumprof')]
class SumpahPengaturan extends KomponenPetugas
{
    use WithFileUploads;

    #[Url(as: 'gel')]
    public ?int $gelombangId = null;

    /** agama => nama */
    public array $rohaniwan = [];

    public array $ttdRohaniwan = [];

    public $ttdDirektur = null;

    /** kunci OP => [singkatan, nama, wakil] */
    public array $op = [];

    public array $ttdOp = [];

    /** kunci prodi => [op, judul, profesi] */
    public array $prodi = [];

    public ?string $tanggalSumpah = null;

    public array $nomor = [];

    public ?int $salinDari = null;

    /** Terapkan juga ke yudisium lain yang diwisuda pada tanggal yang sama. */
    public bool $samakan = false;

    public function mount(): void
    {
        $this->gelombangId ??= TahunAktif::gelombangId();
        $this->muatGelombang();
    }

    public function updatedGelombangId(): void
    {
        $this->muatGelombang();
    }

    private function gelombang(): ?GelombangYudisium
    {
        return $this->gelombangId ? GelombangYudisium::find($this->gelombangId) : null;
    }

    private function muatGelombang(): void
    {
        $this->reset('ttdRohaniwan', 'ttdDirektur', 'ttdOp', 'salinDari', 'samakan');
        $this->resetErrorBag();
        $g = $this->gelombang();
        $f = $g ? FormatSumprof::untuk($g) : FormatSumprof::kosong();
        $this->rohaniwan = array_map(fn ($r) => (string) $r['nama'], $f['rohaniwan']);
        $this->op = array_map(fn ($o) => ['singkatan' => $o['singkatan'], 'nama' => $o['nama'], 'wakil' => (string) $o['wakil']], $f['op']);
        $this->prodi = Prodi::orderBy('urutan')->pluck('id')->mapWithKeys(fn ($id) => ["p{$id}" => [
            'op' => (string) ($f['prodi']["p{$id}"]['op'] ?? ''), 'judul' => (string) ($f['prodi']["p{$id}"]['judul'] ?? ''), 'profesi' => (string) ($f['prodi']["p{$id}"]['profesi'] ?? '')]])->all();
        $this->tanggalSumpah = $g?->tanggal_sumpah?->format('Y-m-d');
        $this->nomor = collect(array_keys(SumpahNaskahPdf::IKRAR))
            ->mapWithKeys(fn ($ag) => [$ag => (string) ($g?->nomor_sumpah[$ag] ?? '')])->all();
    }

    /** Organisasi profesi yang hanya ada pada gelombang ini (belum/tidak ada di gelombang lain). */
    public function tambahOp(): void
    {
        $this->op['b'.Str::lower(Str::random(8))] = ['singkatan' => '', 'nama' => '', 'wakil' => ''];
    }

    public function simpan(): void
    {
        $gambar = 'Tanda tangan harus berupa gambar (PNG/JPG).';
        $this->validate([
            'gelombangId' => ['required', 'exists:gelombang_yudisium,id'],
            'rohaniwan.*' => ['nullable', 'string', 'max:150'],
            'ttdRohaniwan.*' => ['nullable', 'image', 'max:4096'],
            'ttdDirektur' => ['nullable', 'image', 'max:4096'],
            'op.*.singkatan' => ['required', 'string', 'max:20'],
            'op.*.nama' => ['required', 'string', 'max:200'],
            'op.*.wakil' => ['nullable', 'string', 'max:150'],
            'ttdOp.*' => ['nullable', 'image', 'max:4096'],
            'prodi.*.op' => ['nullable', 'string', 'in:'.implode(',', array_keys($this->op))],
            'prodi.*.judul' => ['nullable', 'string', 'max:120'],
            'prodi.*.profesi' => ['nullable', 'string', 'max:120'],
            'tanggalSumpah' => ['nullable', 'date'],
            'nomor.*' => ['nullable', 'string', 'max:80'],
        ], ['*.image' => $gambar, 'ttdRohaniwan.*.image' => $gambar, 'ttdOp.*.image' => $gambar,
            'op.*.singkatan.required' => 'Singkatan organisasi profesi wajib diisi.', 'op.*.nama.required' => 'Nama organisasi profesi wajib diisi.']);

        $g = GelombangYudisium::findOrFail($this->gelombangId);
        $lama = FormatSumprof::untuk($g);
        $dilepas = [];
        // Nama diganti tanpa tanda tangan baru: tanda tangan orang lama tidak boleh ikut tercetak di atas nama baru.
        $ttd = function (?string $ttdLama, ?string $namaLama, ?string $nama, $berkas, string $label) use ($g, &$dilepas) {
            if ($berkas) {
                return $this->simpanTtd($berkas, $g, $label);
            }
            if ($ttdLama && $namaLama !== $nama) {
                $dilepas[] = $nama ?? $namaLama;

                return null;
            }

            return $ttdLama;
        };

        $f = ['rohaniwan' => [], 'op' => [], 'prodi' => [], 'diperiksa' => true, 'asal' => null];
        foreach (array_keys(SumpahNaskahPdf::IKRAR) as $ag) {
            $nama = trim($this->rohaniwan[$ag] ?? '') ?: null;
            $f['rohaniwan'][$ag] = ['nama' => $nama, 'ttd' => $ttd($lama['rohaniwan'][$ag]['ttd'], $lama['rohaniwan'][$ag]['nama'], $nama, $this->ttdRohaniwan[$ag] ?? null, "rohaniwan-{$ag}")];
        }
        foreach ($this->op as $k => $o) {
            $wakil = trim((string) ($o['wakil'] ?? '')) ?: null;
            $f['op'][$k] = ['singkatan' => trim($o['singkatan']), 'nama' => trim($o['nama']), 'wakil' => $wakil,
                'ttd' => $ttd($lama['op'][$k]['ttd'] ?? null, $lama['op'][$k]['wakil'] ?? null, $wakil, $this->ttdOp[$k] ?? null, 'op-'.$o['singkatan'])];
        }
        foreach ($this->prodi as $k => $p) {
            $f['prodi'][$k] = ['op' => $p['op'] ?: null, 'judul' => trim((string) $p['judul']) ?: null, 'profesi' => trim((string) $p['profesi']) ?: null];
        }
        $f['ttd_direktur'] = $this->ttdDirektur ? $this->simpanTtd($this->ttdDirektur, $g, 'direktur') : $lama['ttd_direktur'];

        $sasaran = $this->samakan ? $this->sewisuda($g) : collect();
        $usang = collect([$g, ...$sasaran])->flatMap(fn ($x) => $x->format_sumpah ? FormatSumprof::semuaTtd($x->format_sumpah) : [])->unique();
        DB::transaction(function () use ($g, $f, $sasaran) {
            $tahun = (int) ($this->tanggalSumpah ? substr($this->tanggalSumpah, 0, 4) : $g->tanggal_lulus->format('Y'));
            $g->update(['format_sumpah' => $f, 'tanggal_sumpah' => $this->tanggalSumpah ?: null, 'nomor_sumpah' => SumpahNaskahPdf::susunNomor($this->nomor, $tahun) ?: null]);
            $sasaran->each(fn ($x) => $x->update(['format_sumpah' => $f]));
        });
        $usang->each(fn ($path) => $this->bersihkan($path));

        $nama = collect([$g, ...$sasaran])->map->label()->implode(', ');
        activity()->performedOn($g)->causedBy($this->petugas())->withProperties(['gelombang' => $nama])->log('Pengaturan format sumpah profesi diubah');
        $this->muatGelombang();
        session()->flash('pesan', "Format sumprof {$nama} disimpan. Gelombang lain tidak berubah."
            .($dilepas ? ' Tanda tangan lama dilepas karena namanya berganti: '.implode(', ', $dilepas).'. Unggah tanda tangan yang baru.' : ''));
    }

    /** Salin rohaniwan, OP, dan tanda tangan dari gelombang lain; tanggal dan nomor surat tidak ikut. */
    public function salin(): void
    {
        $this->validate(['salinDari' => ['required', 'different:gelombangId', 'exists:gelombang_yudisium,id']], ['salinDari.*' => 'Pilih gelombang yang formatnya disalin.']);
        $g = GelombangYudisium::findOrFail($this->gelombangId);
        $dari = GelombangYudisium::whereNotNull('format_sumpah')->findOrFail($this->salinDari);
        $usang = $g->format_sumpah ? FormatSumprof::semuaTtd($g->format_sumpah) : [];
        $g->update(['format_sumpah' => ['diperiksa' => false, 'asal' => $dari->label()] + FormatSumprof::untuk($dari)]);
        array_map($this->bersihkan(...), $usang);
        activity()->performedOn($g)->causedBy($this->petugas())->withProperties(['gelombang' => $g->label(), 'dari' => $dari->label()])->log('Format sumpah profesi disalin');
        $this->muatGelombang();
        session()->flash('pesan', "Format {$dari->label()} disalin ke {$g->label()}. Sesuaikan nama yang berganti, lalu simpan.");
    }

    /** Hapus satu tanda tangan pada gelombang ini: jenis direktur | rohaniwan:{agama} | op:{kunci}. */
    public function hapusTtd(string $jenis): void
    {
        $g = $this->gelombang();
        if (! $g?->format_sumpah) {
            return;
        }
        [$apa, $kunci] = array_pad(explode(':', $jenis, 2), 2, '');
        $f = $g->format_sumpah;
        $path = match ($apa) {
            'direktur' => $f['ttd_direktur'] ?? null,
            'rohaniwan' => $f['rohaniwan'][$kunci]['ttd'] ?? null,
            'op' => $f['op'][$kunci]['ttd'] ?? null,
            default => null,
        };
        if (! $path) {
            return;
        }
        match ($apa) {
            'direktur' => $f['ttd_direktur'] = null,
            'rohaniwan' => $f['rohaniwan'][$kunci]['ttd'] = null,
            'op' => $f['op'][$kunci]['ttd'] = null,
        };
        $g->update(['format_sumpah' => $f]);
        $this->bersihkan($path);
        activity()->performedOn($g)->causedBy($this->petugas())->withProperties(['gelombang' => $g->label(), 'jenis' => $apa])->log('Tanda tangan sumpah profesi dihapus');
    }

    /** @return Collection<int, GelombangYudisium> */
    private function sewisuda(GelombangYudisium $g): Collection
    {
        return $g->tanggal_wisuda ? GelombangYudisium::whereDate('tanggal_wisuda', $g->tanggal_wisuda)->whereKeyNot($g->id)->orderBy('tanggal_lulus')->get() : collect();
    }

    private function bersihkan(string $path): void
    {
        if (! FormatSumprof::ttdDipakai($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    /** Nama berkas selalu baru, agar tanda tangan gelombang lain tidak pernah tertimpa. */
    private function simpanTtd($berkas, GelombangYudisium $g, string $label): string
    {
        $tujuan = "sumpah/ttd/g{$g->id}-".Str::slug($label).'-'.Str::lower(Str::random(10)).'.png';
        Storage::disk('local')->makeDirectory(dirname($tujuan));
        TandaTangan::rapikan($berkas->getRealPath(), Storage::disk('local')->path($tujuan));

        return $tujuan;
    }

    public function render()
    {
        $g = $this->gelombang();

        return view('livewire.admin.sumpah-pengaturan', [
            'direktur' => Penandatangan::aktif('direktur', null, $g?->tanggal_sumpah ?? $g?->tanggal_lulus ?? now()),
            'format' => $g ? FormatSumprof::untuk($g) : FormatSumprof::kosong(),
            'semuaGelombang' => $semua = GelombangYudisium::orderByDesc('tanggal_lulus')->get(),
            'sumberSalin' => $semua->filter(fn ($x) => $x->format_sumpah && $x->id !== $g?->id),
            'sewisuda' => $g ? $this->sewisuda($g) : collect(),
            'namaProdi' => Prodi::orderBy('urutan')->get()->mapWithKeys(fn ($p) => ["p{$p->id}" => $p->nama_singkat]),
            'gelombang' => $g,
        ]);
    }
}
