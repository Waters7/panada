<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Jobs\KirimNotifikasi;
use App\Models\Lulusan;
use App\Models\MasalahIjazah;
use App\Models\PerbaikanIjazah;
use App\Models\ProfilPrinter;
use App\Models\ResetKuota;
use App\Models\User;
use App\Rules\PinIjazah;
use App\Services\DraftQuota;
use App\Services\IjazahMerge;
use App\Support\Normalisasi;
use App\Support\Tanggal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

/** Profil lulusan untuk petugas: verifikasi jurusan, masalah, PIN, koreksi data, kuota, tahap, riwayat (M3–M4). */
#[Layout('layouts::panada', ['petugas' => true])]
class LulusanDetail extends KomponenPetugas
{
    public Lulusan $lulusan;

    public string $catatanKeputusan = '';

    public array $masalahBaru = ['kategori' => '', 'catatan' => '', 'penanggung_jawab_id' => null, 'target_selesai' => null];

    public array $catatanSelesai = [];

    public string $pin = '';

    public bool $ubahData = false;

    public array $data = [];

    public string $alasanKuota = '';

    public string $tahapBaru = '';

    public string $alasanTahap = '';

    public function mount(Lulusan $lulusan): void
    {
        abort_unless($this->lulusan()->whereKey($lulusan->id)->exists(), 403, 'Lulusan ini bukan dari jurusan Anda.');
        $this->lulusan = $lulusan;
        $this->isiDataForm();
    }

    private function isiDataForm(): void
    {
        $l = $this->lulusan;
        $this->data = [
            'nama' => $l->nama, 'nim' => $l->nim, 'tempat_lahir' => $l->tempat_lahir, 'tanggal_lahir' => $l->tanggal_lahir,
            'nik' => '', 'jk' => $l->jk, 'agama' => $l->agama, 'judul_tugas_akhir' => (string) $l->judul_tugas_akhir,
        ];
    }

    private function pelaku(): array
    {
        return $this->petugas()->pelaku();
    }

    private function segarkan(string $pesan): void
    {
        $this->lulusan->refresh();
        session()->flash('pesan', $pesan);
    }

    // ---------------- Verifikasi jurusan ----------------

    /** Lembar verifikasi cetak (bertanda tangan) sudah diserahkan lulusan ke admin jurusan. */
    public function terimaLembar(): void
    {
        $v = $this->lulusan->verifikasiTerakhir;
        if (! $v || $this->lulusan->tahap !== TahapIjazah::DikirimLulusan || $v->lembar_diterima_at) {
            return;
        }
        $v->forceFill(['lembar_diterima_at' => now(), 'lembar_diterima_oleh' => $this->petugas()->id])->save();
        $this->lulusan->catat('Lembar verifikasi cetak diterima jurusan', $this->pelaku(), ['kode' => $v->kode_verifikasi]);
        $this->segarkan('Lembar cetak dicatat sudah diterima. Silakan setujui atau kembalikan.');
    }

    public function setujui(): void
    {
        $this->resetErrorBag();
        $l = $this->lulusan;
        if ($l->tahap !== TahapIjazah::DikirimLulusan) {
            $this->addError('catatanKeputusan', 'Hanya lembar yang sudah dikirim lulusan yang bisa disetujui.');

            return;
        }
        if (! $l->verifikasiTerakhir?->lembar_diterima_at) {
            $this->addError('catatanKeputusan', 'Lembar verifikasi cetak belum diterima. Minta lulusan mencetak dan menyerahkannya, lalu tandai "sudah diterima".');

            return;
        }
        DB::transaction(function () use ($l) {
            $l->keputusanJurusan()->create(['user_id' => $this->petugas()->id, 'keputusan' => 'setuju', 'catatan' => $this->catatanKeputusan ?: null]);
            $l->pindahTahap(TahapIjazah::DisetujuiJurusan, $this->pelaku(), $this->catatanKeputusan ?: null);
        });
        $this->catatanKeputusan = '';
        $this->segarkan('Verifikasi disetujui.');
    }

    public function kembalikan(DraftQuota $kuota): void
    {
        $this->validate(['catatanKeputusan' => 'required|string|min:5|max:500'], [
            'catatanKeputusan.required' => 'Catatan wajib diisi saat mengembalikan.',
            'catatanKeputusan.min' => 'Catatan terlalu singkat.',
        ]);
        $l = $this->lulusan;
        if ($l->tahap !== TahapIjazah::DikirimLulusan) {
            $this->addError('catatanKeputusan', 'Hanya lembar yang sudah dikirim lulusan yang bisa dikembalikan.');

            return;
        }

        DB::transaction(function () use ($l, $kuota) {
            $l->keputusanJurusan()->create(['user_id' => $this->petugas()->id, 'keputusan' => 'kembalikan', 'catatan' => $this->catatanKeputusan]);
            $l->pindahTahap(TahapIjazah::DraftDibuka, $this->pelaku(), 'Dikembalikan: '.$this->catatanKeputusan);
            $kuota->tambahKuota($l, 1, 'Dikembalikan jurusan untuk perbaikan', $this->pelaku());
        });

        $this->beriTahu($l, 'Verifikasi draft ijazah dikembalikan', "Verifikasi draft ijazah Anda dikembalikan jurusan: {$this->catatanKeputusan}\nSilakan masuk ke PANADA, buka draft lagi (kesempatan bertambah 1), dan kirim ulang.");
        $this->catatanKeputusan = '';
        $this->segarkan('Dikembalikan ke lulusan; kuota tampil draft ditambah 1.');
    }

    /** Email + WA gateway lewat antrean (App\Jobs\KirimNotifikasi). */
    private function beriTahu(Lulusan $l, string $judul, string $isi): void
    {
        KirimNotifikasi::dispatch($l->id, $judul, $isi)->afterCommit();
    }

    // ---------------- Masalah ----------------

    public function tandaiMasalah(): void
    {
        $this->validate([
            'masalahBaru.kategori' => ['required', Rule::in(MasalahIjazah::KATEGORI)],
            'masalahBaru.catatan' => 'required|string|max:500',
            'masalahBaru.penanggung_jawab_id' => 'nullable|exists:users,id',
            'masalahBaru.target_selesai' => 'nullable|date',
        ], ['masalahBaru.kategori.required' => 'Pilih kategori masalah.', 'masalahBaru.catatan.required' => 'Catatan masalah wajib diisi.']);

        $this->lulusan->masalah()->create($this->masalahBaru + ['dibuka_oleh' => $this->petugas()->id, 'status' => 'terbuka']);
        $this->lulusan->catat('Ditandai bermasalah', $this->pelaku(), ['kategori' => $this->masalahBaru['kategori'], 'catatan' => $this->masalahBaru['catatan']]);
        $this->beriTahu($this->lulusan, 'Ijazah tertahan', 'Ijazah Anda tertahan: '.strtolower($this->masalahBaru['kategori']).'. Hubungi admin jurusan.');
        $this->masalahBaru = ['kategori' => '', 'catatan' => '', 'penanggung_jawab_id' => null, 'target_selesai' => null];
        $this->segarkan('Lulusan ditandai bermasalah. Proses ijazah tertahan sampai masalah diselesaikan.');
    }

    public function selesaikanMasalah(int $id): void
    {
        $catatan = trim($this->catatanSelesai[$id] ?? '');
        if ($catatan === '') {
            $this->addError("catatanSelesai.$id", 'Tulis catatan penyelesaian.');

            return;
        }
        $m = $this->lulusan->masalah()->whereKey($id)->where('status', 'terbuka')->firstOrFail();
        $m->update(['status' => 'selesai', 'diselesaikan_oleh' => $this->petugas()->id, 'catatan_selesai' => $catatan]);
        $this->lulusan->catat('Masalah diselesaikan', $this->pelaku(), ['kategori' => $m->kategori, 'catatan' => $catatan]);
        unset($this->catatanSelesai[$id]);
        $this->segarkan('Masalah diselesaikan.');
    }

    // ---------------- PIN ----------------

    public function simpanPin(): void
    {
        $l = $this->lulusan->loadMissing('prodi', 'gelombang');
        abort_if($l->tahap->minimal(TahapIjazah::Tercetak) && ! $this->petugas()->akademik(), 403);
        $this->pin = preg_replace('/\D/', '', $this->pin);

        $this->validate(['pin' => ['nullable', new PinIjazah(
            config('panada.kode_pt'), (string) $l->prodi->kode_prodi, (int) $l->gelombang->tanggal_lulus->format('Y'),
        )]]);

        if ($this->pin !== '' && ($pemilik = Lulusan::cariPin($this->pin)) && $pemilik->id !== $l->id) {
            $this->addError('pin', "PIN sudah dipakai NIM {$pemilik->nim}.");

            return;
        }
        if ($this->pin !== '' && PerbaikanIjazah::where('pin_baru_hash', Lulusan::hash($this->pin))->exists()) {
            $this->addError('pin', 'PIN sudah dipakai sebagai PIN perbaikan ijazah.');

            return;
        }
        $ada = (bool) $l->pin;
        $l->pin = $this->pin !== '' ? $this->pin : null;
        $l->save();
        $l->catat($ada ? 'PIN diubah' : 'PIN diisi', $this->pelaku(), ['pin' => $l->pin ? substr($l->pin, 0, 6).'…'.substr($l->pin, -5) : null]);
        $this->pin = '';
        $this->segarkan('PIN disimpan.');
    }

    // ---------------- Koreksi data ----------------

    /** Terapkan NIK usulan lulusan (verifikasi status "koreksi") setelah dicocokkan dengan foto KTP. */
    public function terapkanNik(): void
    {
        abort_if($this->lulusan->tahap->minimal(TahapIjazah::Tercetak) && ! $this->petugas()->akademik(), 403, 'Ijazah sudah tercetak; koreksi lewat bagian akademik.');
        $l = $this->lulusan;
        $nik = $l->verifikasiTerakhir?->nik_status === 'koreksi' ? $l->verifikasiTerakhir->nikUsulan() : null;
        abort_unless($nik && strlen($nik) === 16, 422, 'Tidak ada NIK usulan.');
        if (($lain = Lulusan::cariNik($nik)) && $lain->id !== $l->id) {
            $this->addError('nik', 'NIK usulan sudah tercatat atas nama '.$lain->nama.'.');

            return;
        }
        $lama = ['nik' => ['lama' => $l->nik ? '••••'.substr($l->nik, -4) : null, 'baru' => '••••'.substr($nik, -4)]];
        $l->nik = $nik;
        $l->save();
        $l->catat('Data dikoreksi', $this->pelaku(), $lama);
        activity()->causedBy($this->petugas())->performedOn($l)->withProperties(['perubahan' => ['nik' => 'usulan lulusan diterapkan'], 'peran' => $this->petugas()->namaPeran()])->log('Koreksi data lulusan');
        $this->isiDataForm();
        $this->segarkan('NIK usulan lulusan diterapkan; NIK lama tersimpan (tersamar) di riwayat.');
    }

    public function simpanData(): void
    {
        abort_if($this->lulusan->tahap->minimal(TahapIjazah::Tercetak) && ! $this->petugas()->akademik(), 403, 'Ijazah sudah tercetak; koreksi lewat bagian akademik.');
        $this->data['nim'] = Normalisasi::nim((string) ($this->data['nim'] ?? ''));
        $this->validate([
            'data.nama' => 'required|string|max:150',
            'data.nim' => ['required', 'regex:/^\d{8,15}$/', Rule::unique('lulusan', 'nim')->ignore($this->lulusan->id)],
            'data.tempat_lahir' => 'required|string|max:100',
            'data.tanggal_lahir' => 'required|date_format:Y-m-d|before:today',
            'data.nik' => 'nullable|digits:16',
            'data.jk' => 'nullable|in:L,P',
            'data.agama' => 'nullable|in:Islam,Kristen,Katolik,Hindu,Buddha,Konghucu',
            'data.judul_tugas_akhir' => 'nullable|string|max:500',
        ], ['data.nim.regex' => 'NIM harus 8–15 digit angka.', 'data.nim.unique' => 'NIM ini sudah dipakai lulusan lain.', 'data.nik.digits' => 'NIK harus 16 digit.', 'data.tanggal_lahir.date_format' => 'Pilih tanggal lahir dari pemilih tanggal.']);

        $l = $this->lulusan;
        $baru = [
            'nama' => trim(preg_replace('/\s+/', ' ', $this->data['nama'])),
            'nim' => $this->data['nim'],
            'tempat_lahir' => trim($this->data['tempat_lahir']),
            'tanggal_lahir' => $this->data['tanggal_lahir'],
            'jk' => $this->data['jk'] ?: null,
            'agama' => $this->data['agama'] ?: null,
            'judul_tugas_akhir' => trim(preg_replace('/\s+/', ' ', (string) ($this->data['judul_tugas_akhir'] ?? ''))) ?: null,
        ];
        $lama = [];
        foreach ($baru as $k => $v) {
            if ((string) $l->{$k} !== (string) $v) {
                $lama[$k] = ['lama' => $k === 'tanggal_lahir' ? Tanggal::indo($l->tanggalLahir()) : $l->{$k}, 'baru' => $k === 'tanggal_lahir' ? Tanggal::indo(Tanggal::baca($v)) : $v];
            }
        }
        if ($nik = Normalisasi::nik($this->data['nik'] ?? '')) {
            $baru['nik'] = $nik;
            $lama['nik'] = ['lama' => $l->nik ? '••••'.substr($l->nik, -4) : null, 'baru' => '••••'.substr($nik, -4)];
        }
        if (! $lama) {
            $this->ubahData = false;

            return;
        }
        $l->fill($baru)->save();
        $l->catat('Data dikoreksi', $this->pelaku(), $lama);
        // Catatan audit terpisah (spatie activitylog) dengan peran pengubah.
        activity()->causedBy($this->petugas())->performedOn($l)
            ->withProperties(['perubahan' => array_diff_key($lama, ['nik' => 1]), 'peran' => $this->petugas()->namaPeran()])
            ->log('Koreksi data lulusan');
        $this->ubahData = false;
        $this->isiDataForm();
        $this->segarkan('Data lulusan dikoreksi; nilai lama tersimpan di riwayat.');
    }

    // ---------------- Kuota draft ----------------

    public function ajukanReset(): void
    {
        $this->validate(['alasanKuota' => 'required|string|min:5|max:300'], ['alasanKuota.required' => 'Alasan wajib diisi.']);
        ResetKuota::create(['lulusan_id' => $this->lulusan->id, 'diajukan_oleh' => $this->petugas()->id, 'alasan' => $this->alasanKuota]);
        $this->lulusan->catat('Pengajuan reset kuota draft', $this->pelaku(), ['alasan' => $this->alasanKuota]);
        $this->alasanKuota = '';
        $this->segarkan('Pengajuan reset dikirim ke bagian akademik.');
    }

    public function tambahKuota(DraftQuota $kuota, ?int $pengajuanId = null): void
    {
        abort_unless($this->petugas()->can('kuota.tambah'), 403);
        $this->resetErrorBag('alasanKuota');
        $pengajuan = $pengajuanId ? ResetKuota::where('lulusan_id', $this->lulusan->id)->where('status', 'diajukan')->findOrFail($pengajuanId) : null;
        $alasan = $pengajuan?->alasan ?? $this->alasanKuota;
        if (trim($alasan) === '') {
            $this->addError('alasanKuota', 'Alasan wajib diisi.');

            return;
        }
        DB::transaction(function () use ($kuota, $pengajuan, $alasan) {
            $kuota->tambahKuota($this->lulusan, 1, $alasan, $this->pelaku());
            if ($pengajuan) {
                $pengajuan->update(['status' => 'disetujui', 'disetujui_oleh' => $this->petugas()->id]);
            } else {
                ResetKuota::create(['lulusan_id' => $this->lulusan->id, 'diajukan_oleh' => $this->petugas()->id, 'disetujui_oleh' => $this->petugas()->id, 'alasan' => $alasan, 'status' => 'disetujui']);
            }
        });
        $this->alasanKuota = '';
        $this->segarkan('Kuota tampil draft ditambah 1.');
    }

    // ---------------- Tahap (akademik) ----------------

    public function ubahTahap(): void
    {
        abort_unless($this->petugas()->akademik(), 403);
        $ke = TahapIjazah::tryFrom((int) $this->tahapBaru);
        if (! $ke || ! in_array($ke, self::tahapAdmin(), true)) {
            $this->addError('tahapBaru', 'Pilih tahap.');

            return;
        }
        if ($alasan = $this->lulusan->alasanTidakBisaKe($ke)) {
            $this->addError('tahapBaru', $alasan);

            return;
        }
        if ($ke === TahapIjazah::Tercetak) {
            $this->addError('tahapBaru', 'Tahap Tercetak tercatat otomatis saat ijazah dicetak.');

            return;
        }
        $this->lulusan->pindahTahap($ke, $this->pelaku(), $this->alasanTahap ?: null);
        $this->tahapBaru = $this->alasanTahap = '';
        $this->segarkan('Tahap diubah menjadi '.$ke->label().'.');
    }

    /** @return list<TahapIjazah> */
    public static function tahapAdmin(): array
    {
        return [TahapIjazah::SiapCetak, TahapIjazah::Tercetak, TahapIjazah::ProsesTtdKajur, TahapIjazah::ProsesTtdDirektur, TahapIjazah::SiapDiambil];
    }

    public function render(IjazahMerge $merge)
    {
        $l = $this->lulusan->load(['prodi.jurusan', 'gelombang', 'verifikasiTerakhir', 'masalah.pembuka', 'masalah.penanggungJawab', 'keputusanJurusan.user', 'resetKuota.pengaju', 'cetak.user']);

        return view('livewire.admin.lulusan-detail', [
            'l' => $l,
            'v' => $l->verifikasiTerakhir,
            'kekurangan' => $merge->kekurangan($l),
            'riwayat' => $l->riwayat()->get(),
            'sisaKuota' => app(DraftQuota::class)->sisa($l),
            'akademik' => $this->petugas()->akademik(),
            'bolehKuota' => $this->petugas()->can('kuota.tambah'),
            'petugasLain' => User::orderBy('name')->get(['id', 'name']),
            'printer' => ProfilPrinter::orderBy('nama')->get(),
        ])->title($l->nama);
    }
}
