<?php

namespace App\Livewire\Admin;

use App\Models\Pengaturan;
use App\Models\TracerKiriman as Kiriman;
use App\Models\TracerManual as Isian;
use App\Services\RekapTracer;
use App\Services\TracerManualExcel;
use App\Support\Qr;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/** Kiriman tracer dari halaman tanpa login: tautan/QR, penanda duplikat, hapus, dan unduhan templat tersendiri. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Kiriman Tracer Tanpa Login')]
class TracerKiriman extends KomponenPetugas
{
    /** '' semua | dipakai | duplikat */
    #[Url]
    public string $tampil = '';

    #[Url]
    public string $cari = '';

    public function ubahStatus(): void
    {
        $buka = ! Kiriman::dibuka();
        Pengaturan::simpan(Kiriman::KUNCI_TUTUP, $buka ? null : '1', $this->petugas()->id);
        activity()->causedBy($this->petugas())->log($buka ? 'Membuka isian tracer tanpa login' : 'Menutup isian tracer tanpa login');
    }

    public function hapus(int $id): void
    {
        $k = Kiriman::findOrFail($id);
        activity()->causedBy($this->petugas())->performedOn($k)->withProperties(['nim' => $k->nim])->log('Menghapus kiriman tracer tanpa login');
        $k->delete();
        session()->flash('pesan', "Kiriman {$k->nama} ({$k->nim}) dihapus.");
    }

    /**
     * Semua kiriman, terbaru dulu, dengan statusnya: hanya kiriman terbaru tiap NIM yang dipakai, dan hanya bila
     * alumninya belum mengisi di SI-Poltekkes dan belum diisikan petugas.
     *
     * @return Collection<int, array{k: Kiriman, jumlah: int, status: string}>
     */
    private function baris(): Collection
    {
        $semua = Kiriman::latest()->latest('id')->get();
        $portal = app(RekapTracer::class)->sudahDiPortal($semua->pluck('nim'));
        $petugas = Isian::whereIn('nim', $semua->pluck('nim')->unique())->pluck('nim')->flip();
        $jumlah = $semua->countBy('nim');
        $terlihat = [];

        return $semua->map(function (Kiriman $k) use ($portal, $petugas, $jumlah, &$terlihat) {
            $lama = isset($terlihat[$k->nim]);
            $terlihat[$k->nim] = true;

            return ['k' => $k, 'jumlah' => $jumlah[$k->nim], 'status' => match (true) {
                $portal->has('n'.$k->nim) => 'portal',
                $petugas->has($k->nim) => 'petugas',
                $lama => 'lama',
                default => 'dipakai',
            }];
        });
    }

    public function unduh(TracerManualExcel $excel)
    {
        $kirim = $this->baris()->where('status', 'dipakai')->pluck('k')->sortBy(fn (Kiriman $k) => $k->kode_prodi.' '.$k->nama);
        if ($kirim->isEmpty()) {
            $this->addError('unduh', 'Belum ada kiriman yang perlu dikirim.');

            return null;
        }
        try {
            $isi = $excel->buat($kirim, $this->petugas());
        } catch (\RuntimeException $e) {
            $this->addError('unduh', $e->getMessage());

            return null;
        }
        activity()->causedBy($this->petugas())->withProperties(['jumlah' => $kirim->count()])->log('Mengunduh templat tracer dari kiriman tanpa login');

        return response()->streamDownload(fn () => print ($isi), 'tracer-kiriman-'.now()->format('d-m-Y').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function render()
    {
        $semua = $this->baris();
        $kata = mb_strtolower(trim($this->cari));
        $tautan = route('isi-tracer');

        return view('livewire.admin.tracer-kiriman', [
            'jumlahSemua' => $semua->count(),
            'jumlahOrang' => $semua->pluck('k.nim')->unique()->count(),
            'jumlahDipakai' => $semua->where('status', 'dipakai')->count(),
            'daftar' => $semua
                ->when($this->tampil === 'dipakai', fn ($c) => $c->where('status', 'dipakai'))
                ->when($this->tampil === 'duplikat', fn ($c) => $c->where('jumlah', '>', 1)->sortBy('k.nim'))
                ->when($kata !== '', fn ($c) => $c->filter(fn ($b) => str_contains(mb_strtolower($b['k']->nama), $kata) || str_contains($b['k']->nim, $kata))),
            'dibuka' => Kiriman::dibuka(),
            'tahun' => (int) config('panada.tracer.tahun_survei'),
            'tautan' => $tautan,
            'qr' => Qr::dataUri($tautan, 600),
        ]);
    }
}
