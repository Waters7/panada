<?php

namespace App\Livewire\Admin;

use App\Enums\TahapIjazah;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\PerbaikanIjazah;
use App\Models\Prodi;
use App\Rules\PinIjazah;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

/**
 * Isi PIN ijazah sekaligus untuk lulusan yang belum punya PIN (sebelum Tercetak).
 * Admin jurusan hanya melihat jurusannya; aturan PIN sama dengan isian satu per satu (App\Rules\PinIjazah, unik).
 */
#[Layout('layouts::panada', ['petugas' => true])]
#[Title('Isi PIN Ijazah')]
class IsiPin extends KomponenPetugas
{
    public const MAKS = 300;

    #[Url(as: 'gel')]
    public ?int $gelombangId = null;

    #[Url]
    public string $prodi = '';

    #[Url]
    public string $cari = '';

    /** @var array<int|string, string> id lulusan => PIN yang diketik */
    public array $pins = [];

    /** @var array<int|string, string> id lulusan => pesan galat */
    public array $galat = [];

    public string $tempel = '';

    public ?string $hasil = null;

    public function mount(): void
    {
        // Mulai dari gelombang terlama yang masih ada lulusan belum ber-PIN (periode sebelumnya didahulukan).
        $this->gelombangId ??= $this->pengingatPin()->first()['gelombang']->id
            ?? GelombangYudisium::orderByDesc('tanggal_lulus')->value('id');
    }

    private function query()
    {
        return $this->lulusan()
            ->with('prodi:id,nama_singkat,kode_prodi,jurusan_id', 'gelombang:id,nama,tanggal_lulus')
            ->whereNull('pin_hash')
            ->where('tahap', '<', TahapIjazah::Tercetak->value)
            ->when($this->gelombangId, fn ($q) => $q->where('gelombang_id', $this->gelombangId))
            ->when($this->prodi !== '', fn ($q) => $q->where('prodi_id', (int) $this->prodi))
            ->cari($this->cari);
    }

    /** Tempel dua kolom dari Excel (NIM lalu PIN, dipisah tab/spasi/titik koma) ke isian tabel. */
    public function terapkanTempel(): void
    {
        $peta = $this->query()->pluck('id', 'nim');
        $masuk = 0;
        $tidakAda = [];
        foreach (preg_split('/\R/', $this->tempel) as $baris) {
            $kolom = preg_split('/[\t;,]+|\s{2,}|\s(?=\d{15,})/', trim($baris));
            if (count($kolom) < 2) {
                continue;
            }
            $nim = preg_replace('/\D/', '', $kolom[0]);
            $pin = preg_replace('/\D/', '', $kolom[1]);
            if ($nim === '' || $pin === '') {
                continue;
            }
            if (isset($peta[$nim])) {
                $this->pins[$peta[$nim]] = $pin;
                $masuk++;
            } else {
                $tidakAda[] = $nim;
            }
        }
        $this->tempel = '';
        $this->hasil = "{$masuk} PIN ditempel ke tabel; periksa lalu tekan Simpan semua."
            .($tidakAda ? ' Tidak ada di tabel (sudah ber-PIN, sudah dicetak, beda jurusan/gelombang, atau salah NIM): '.implode(', ', array_slice($tidakAda, 0, 15)).(count($tidakAda) > 15 ? ', …' : '').'.' : '');
    }

    public function simpan(): void
    {
        $this->galat = [];
        $isian = collect($this->pins)->map(fn ($p) => preg_replace('/\D/', '', (string) $p))->filter()->all();
        if (! $isian) {
            $this->hasil = 'Belum ada PIN yang diisi.';

            return;
        }

        // Hanya baris yang memang tampil untuk petugas ini (jurusan sendiri, belum ber-PIN, belum Tercetak).
        $daftar = $this->lulusan()->with('prodi', 'gelombang')->whereNull('pin_hash')
            ->where('tahap', '<', TahapIjazah::Tercetak->value)->whereIn('id', array_keys($isian))->get()->keyBy('id');

        $kembar = array_keys(array_filter(array_count_values($isian), fn ($n) => $n > 1));
        $siap = [];
        foreach ($isian as $id => $pin) {
            $l = $daftar->get((int) $id);
            if (! $l) {
                $this->galat[$id] = 'Tidak bisa diisi dari sini.';

                continue;
            }
            $v = Validator::make(['pin' => $pin], ['pin' => [new PinIjazah(
                config('panada.kode_pt'), (string) $l->prodi->kode_prodi, (int) $l->gelombang->tanggal_lulus->format('Y'),
            )]]);
            if ($v->fails()) {
                $this->galat[$id] = $v->errors()->first('pin');
            } elseif (in_array($pin, $kembar, true)) {
                $this->galat[$id] = 'PIN ini diketik untuk lebih dari satu lulusan.';
            } elseif ($pemilik = Lulusan::cariPin($pin)) {
                $this->galat[$id] = "PIN sudah dipakai NIM {$pemilik->nim}.";
            } elseif (PerbaikanIjazah::where('pin_baru_hash', Lulusan::hash($pin))->exists()) {
                $this->galat[$id] = 'PIN sudah dipakai sebagai PIN perbaikan ijazah.';
            } else {
                $siap[$id] = $pin;
            }
        }

        $pelaku = $this->petugas()->pelaku();
        DB::transaction(function () use ($siap, $daftar, $pelaku) {
            foreach ($siap as $id => $pin) {
                $l = $daftar->get((int) $id);
                $l->pin = $pin;
                $l->save();
                $l->catat('PIN diisi', $pelaku, ['pin' => substr($pin, 0, 6).'…'.substr($pin, -5), 'cara' => 'isi PIN massal']);
            }
        });
        foreach (array_keys($siap) as $id) {
            unset($this->pins[$id]);
        }
        Cache::forget("menu-lencana:{$this->petugas()->id}");

        $n = count($siap);
        $g = count($this->galat);
        $this->hasil = "{$n} PIN tersimpan.".($g ? " {$g} belum tersimpan; perbaiki isian bertanda merah." : '');
    }

    public function updated(string $prop): void
    {
        if (in_array($prop, ['gelombangId', 'prodi', 'cari'], true)) {
            $this->galat = [];
            $this->hasil = null;
        }
    }

    public function render()
    {
        $kunci = $this->jurusanTerkunci();

        return view('livewire.admin.isi-pin', [
            'daftar' => $this->query()->orderBy('prodi_id')->orderBy('nama')->limit(self::MAKS)->get(),
            'jumlah' => $this->query()->count(),
            'pengingat' => $this->pengingatPin(),
            'semuaGelombang' => GelombangYudisium::orderByDesc('tanggal_lulus')->get(['id', 'nama', 'tanggal_lulus']),
            'semuaProdi' => Prodi::when($kunci, fn ($q) => $q->where('jurusan_id', $kunci))->orderBy('urutan')->get(['id', 'nama_singkat', 'kelas']),
            'kodePt' => config('panada.kode_pt'),
        ]);
    }
}
