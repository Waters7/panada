<?php

namespace App\Livewire\Concerns;

use App\Support\Normalisasi;
use App\Support\PilihanTracer;
use Illuminate\Validation\Rule;

/** Isian tracer sesuai kolom templat SI-Poltekkes; dipakai halaman petugas dan halaman tanpa login. */
trait FormTracer
{
    private const KOSONG = ['nim' => '', 'nama' => '', 'kode_prodi' => '', 'lanjut_studi' => '', 'bekerja' => '', 'alasan_tidak_bekerja' => '',
        'jenis_tempat_kerja' => '', 'sesuai_profesi' => '', 'bidang' => '', 'jabatan' => '', 'instansi' => '', 'provinsi' => '', 'negara' => '',
        'tgl_kerja_pertama' => '', 'status_kepegawaian' => ''];

    /** @var array<string, mixed> */
    public array $form = self::KOSONG;

    /** Daftar bidang mengikuti "sesuai profesi": pilihan lama yang tidak cocok dikosongkan. */
    public function updatedFormSesuaiProfesi(): void
    {
        $this->form['bidang'] = '';
    }

    private function sesuaiProfesi(): ?bool
    {
        return match ($this->form['sesuai_profesi'] ?? '') {
            'ya' => true,
            'tidak' => false,
            default => null,
        };
    }

    /** @return list<string> */
    private function daftarBidang(): array
    {
        return PilihanTracer::bidang($this->sesuaiProfesi());
    }

    private function rapikanForm(): void
    {
        $this->form = array_map(fn ($v) => trim(preg_replace('/\s+/u', ' ', is_scalar($v) ? (string) $v : '')), [...self::KOSONG, ...array_intersect_key($this->form, self::KOSONG)]);
        $this->form['nim'] = Normalisasi::nim($this->form['nim']);
    }

    /**
     * Memeriksa isian yang sudah dirapikan.
     *
     * @param  array<string, mixed>  $identitas  aturan tambahan, termasuk form.nim
     * @param  array<string, string>  $pesan
     * @return array<string, mixed> nilai siap simpan ke tracer_manual
     */
    private function periksaForm(array $identitas, array $pesan = []): array
    {
        $kerja = $this->form['bekerja'] === 'ya';
        $luar = $this->form['jenis_tempat_kerja'] === PilihanTracer::LUAR_NEGERI;
        $sesuai = $this->sesuaiProfesi();

        // Kolom yang tidak berlaku untuk jawabannya harus kosong (sel abu-abu di templat).
        $kosongkan = $kerja
            ? ['alasan_tidak_bekerja', $luar ? 'provinsi' : 'negara']
            : ['jenis_tempat_kerja', 'sesuai_profesi', 'bidang', 'jabatan', 'instansi', 'provinsi', 'negara', 'tgl_kerja_pertama', 'status_kepegawaian'];
        $this->form = [...$this->form, ...array_fill_keys($kosongkan, '')];

        $tulisan = ['required', 'string', 'min:2', 'max:255', 'not_regex:/^[\d\s.,]+$/'];
        $d = $this->validate([
            ...$identitas,
            'form.nama' => $tulisan,
            'form.kode_prodi' => ['required', Rule::in(array_map('strval', array_keys(PilihanTracer::PRODI)))],
            'form.lanjut_studi' => 'required|in:ya,tidak',
            'form.bekerja' => 'required|in:ya,tidak',
            ...($this->form['bekerja'] === 'tidak' ? [
                'form.alasan_tidak_bekerja' => ['required', 'string', 'min:3', 'max:255', 'regex:/\p{L}/u', function ($a, $v, $gagal) {
                    if (mb_strtolower($v) === 'melanjutkan studi' && $this->form['lanjut_studi'] === 'tidak') {
                        $gagal('Alasannya melanjutkan studi, jadi jawaban "melanjutkan studi" di atas harus Ya.');
                    }
                }],
            ] : []),
            ...($kerja ? [
                'form.jenis_tempat_kerja' => ['required', Rule::in(PilihanTracer::JENIS)],
                'form.sesuai_profesi' => 'required|in:ya,tidak',
                'form.bidang' => ['required', Rule::in(PilihanTracer::bidang($sesuai))],
                'form.jabatan' => $tulisan,
                'form.instansi' => $tulisan,
                'form.provinsi' => $luar ? [] : ['required', Rule::in(PilihanTracer::PROVINSI)],
                'form.negara' => $luar ? ['required', Rule::in(PilihanTracer::NEGARA)] : [],
                'form.tgl_kerja_pertama' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
                'form.status_kepegawaian' => ['required', Rule::in(PilihanTracer::KEPEGAWAIAN)],
            ] : []),
        ], [
            ...$pesan,
            'required' => 'Wajib diisi.',
            'in' => 'Pilih dari daftar.',
            'form.nim.digits_between' => 'NIM terdiri dari 5 sampai 20 angka.',
            'min' => 'Terlalu pendek.',
            'max' => 'Paling banyak 255 huruf.',
            'form.alasan_tidak_bekerja.regex' => 'Alasan harus berupa tulisan.',
            'not_regex' => 'Harus berupa tulisan, bukan angka saja.',
            'form.tgl_kerja_pertama.*' => 'Isi tanggal antara 1 Januari 2000 dan hari ini.',
        ])['form'];

        $simpan = array_map(fn ($v) => $v === '' ? null : $v, [...$this->form, ...$d]);
        $simpan['lanjut_studi'] = $d['lanjut_studi'] === 'ya';
        $simpan['bekerja'] = $kerja;
        $simpan['sesuai_profesi'] = $kerja ? $sesuai : null;

        return $simpan;
    }
}
