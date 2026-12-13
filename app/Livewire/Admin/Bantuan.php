<?php

namespace App\Livewire\Admin;

use App\Models\PermintaanBantuan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/** Kotak masuk permintaan bantuan dari halaman publik. Admin jurusan hanya melihat jurusannya. */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Permintaan Bantuan')]
class Bantuan extends KomponenPetugas
{
    use WithPagination;

    #[Url]
    public string $status = 'terbuka';

    #[Url]
    public string $cari = '';

    public ?int $dipilih = null;

    public string $tanggapan = '';

    public string $statusBaru = 'diproses';

    public function updated(string $prop): void
    {
        if (in_array($prop, ['status', 'cari'], true)) {
            $this->resetPage();
        }
    }

    private function cariPermintaan(int $id): PermintaanBantuan
    {
        return PermintaanBantuan::untuk($this->petugas())->findOrFail($id);
    }

    public function pilih(int $id): void
    {
        $p = $this->cariPermintaan($id);
        $this->dipilih = $p->id;
        $this->tanggapan = '';   // catatan baru; riwayat ditampilkan di atas formulir
        $this->statusBaru = $p->status === 'baru' ? 'diproses' : $p->status;
        $this->resetErrorBag();
    }

    public function tutup(): void
    {
        $this->dipilih = null;
    }

    public function simpan(): void
    {
        $p = $this->cariPermintaan((int) $this->dipilih);
        $data = $this->validate([
            'statusBaru' => ['required', Rule::in(array_keys(PermintaanBantuan::STATUS))],
            'tanggapan' => [$this->statusBaru === 'selesai' && ! $p->tindakLanjut()->whereNotNull('catatan')->exists() ? 'required' : 'nullable', 'string', 'max:2000'],
        ], ['tanggapan.required' => 'Tulis tindak lanjut sebelum menandai selesai.']);

        $lama = $p->status;
        $catatan = trim((string) $data['tanggapan']) ?: null;
        if (! $catatan && $lama === $data['statusBaru']) {
            $this->addError('tanggapan', 'Tulis catatan tindak lanjut atau ubah statusnya.');

            return;
        }
        // Setiap catatan/ubah status menjadi entri riwayat yang terlihat oleh pelapor.
        $p->tindakLanjut()->create(['status' => $data['statusBaru'], 'catatan' => $catatan, 'user_id' => $this->petugas()->id]);
        $p->update([
            'status' => $data['statusBaru'],
            'tanggapan' => $catatan ?? $p->tanggapan,
            'ditangani_oleh' => $this->petugas()->id,
            'selesai_at' => $data['statusBaru'] === 'selesai' ? ($p->selesai_at ?? now()) : null,
        ]);
        activity('bantuan')->causedBy($this->petugas())->performedOn($p)
            ->withProperties(['dari' => $lama, 'ke' => $p->status])
            ->log("Permintaan bantuan {$p->kode}: {$lama} → {$p->status}");
        Cache::forget("menu-lencana:{$this->petugas()->id}");

        $this->dipilih = null;
        session()->flash('pesan', "Permintaan {$p->kode} disimpan: ".PermintaanBantuan::STATUS[$p->status].'.');
    }

    public function render()
    {
        $q = PermintaanBantuan::untuk($this->petugas())->with('prodi:id,nama_singkat', 'lulusan:id,nim,tahap', 'petugas:id,name')
            ->when($this->status === 'terbuka', fn ($q) => $q->where('status', '!=', 'selesai'))
            ->when(array_key_exists($this->status, PermintaanBantuan::STATUS), fn ($q) => $q->where('status', $this->status))
            ->when(trim($this->cari) !== '', function ($q) {
                $c = '%'.trim($this->cari).'%';
                $q->where(fn ($w) => $w->where('nama', 'like', $c)->orWhere('nim', 'like', $c)->orWhere('kode', 'like', $c));
            });

        $hitung = PermintaanBantuan::untuk($this->petugas())->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

        return view('livewire.admin.bantuan', [
            'daftar' => $q->orderByRaw("FIELD(status, 'baru', 'diproses', 'selesai')")->latest()->paginate(25),
            'hitung' => $hitung,
            'terpilih' => $this->dipilih ? $this->cariPermintaan($this->dipilih) : null,
        ]);
    }
}
