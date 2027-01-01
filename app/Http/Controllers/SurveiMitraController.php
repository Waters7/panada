<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\SurveiMitra;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Formulir publik survei kepuasan institusi mitra luar negeri (Indonesia, Inggris, Jepang; tanpa akun). */
class SurveiMitraController extends Controller
{
    /** Bahasa pilihan pengguna; bawaan Inggris. Hanya berlaku di survei. */
    private function bahasa(Request $r): string
    {
        $b = $r->input('bahasa');
        $b = is_string($b) && isset(SurveiMitra::BAHASA[$b]) ? $b : 'en';
        app()->setLocale($b);

        return $b;
    }

    public function form(Request $r): View
    {
        $bahasa = $this->bahasa($r);
        $dibuka = SurveiMitra::dibuka();

        return view('publik.survei-mitra', [
            'bahasa' => $bahasa,
            'i' => SurveiMitra::BAHASA[$bahasa][0],
            'dibuka' => $dibuka,
            'tahun' => SurveiMitra::tahunBerjalan(),
            // Pengelola boleh melihat formulir sebelum dibuka; kiriman tetap ditolak.
            'pratinjau' => ! $dibuka && (bool) auth('web')->user()?->can('survei.kelola'),
            'terkirim' => session('survei_terkirim'),
            'kunci' => old('kunci', (string) Str::uuid()),
            'semuaProdi' => Prodi::orderBy('urutan')->orderBy('id')->get(['id', 'nama_singkat', 'jenjang']),
        ]);
    }

    /** Poster A4 berisi QR formulir untuk dicetak atau diunduh petugas. */
    public function qr(Request $r): View
    {
        $b = $r->query('bahasa');
        $b = is_string($b) && isset(SurveiMitra::BAHASA[$b]) ? $b : '';

        return view('admin.survei-mitra-qr', [
            'bahasa' => $b,
            'tautan' => route('survei-mitra', array_filter(['bahasa' => $b])),
            'dibuka' => SurveiMitra::dibuka(),
            'tahun' => SurveiMitra::tahunBerjalan(),
        ]);
    }

    public function kirim(Request $r): RedirectResponse
    {
        $bahasa = $this->bahasa($r);
        $kembali = route('survei-mitra', ['bahasa' => $bahasa]);

        // Kolom jebakan bot: manusia tidak melihat/mengisinya.
        if (filled($r->input('situs'))) {
            return redirect()->to($kembali)->with('survei_terkirim', 'lulusan');
        }
        if (! SurveiMitra::dibuka()) {
            return redirect()->to($kembali)->withInput()->withErrors(['tutup' => __('survei.galat.tutup')]);
        }

        foreach (['institusi', 'negara', 'responden', 'jabatan', 'periode'] as $k) {
            $r->merge([$k => $r->filled($k) ? Str::squish((string) $r->string($k)) : null]);
        }

        $wajib = __('survei.galat.wajib');
        $pilih = __('survei.galat.pilih');
        $data = $r->validate([
            'kunci' => ['required', 'uuid'],
            'kategori' => ['required', Rule::in(array_keys(SurveiMitra::KATEGORI))],
            'institusi' => ['required', 'string', 'max:150'],
            'negara' => ['required', 'string', 'max:80'],
            'responden' => ['nullable', 'string', 'max:150'],
            'jabatan' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'prodi' => ['required', Rule::when($r->input('prodi') !== 'beberapa', [Rule::exists('prodi', 'id')])],
            'periode' => ['required', 'string', 'max:100'],
            'jumlah_dinilai' => ['required', 'integer', 'between:1,9999'],
            'skor' => ['required', 'array:'.implode(',', array_keys(SurveiMitra::BUTIR))],
            ...collect(SurveiMitra::BUTIR)->mapWithKeys(fn ($_, $b) => ["skor.$b" => ['required', Rule::in(array_keys(SurveiMitra::SKALA))]])->all(),
            'bersedia' => ['required', Rule::in(array_keys(SurveiMitra::BERSEDIA))],
            'keunggulan' => ['nullable', 'string', 'max:3000'],
            'perlu_ditingkatkan' => ['nullable', 'string', 'max:3000'],
            'saran' => ['nullable', 'string', 'max:3000'],
        ], [
            'required' => $wajib,
            'in' => $pilih,
            'exists' => $pilih,
            'max' => __('survei.galat.panjang'),
            'kategori.required' => $pilih,
            'prodi.required' => $pilih,
            'bersedia.required' => $pilih,
            'skor.*.required' => __('survei.galat.skor'),
            'email.email' => __('survei.galat.email'),
            'jumlah_dinilai.integer' => __('survei.galat.angka'),
            'jumlah_dinilai.between' => __('survei.galat.rentang'),
        ]);

        $skor = [];
        foreach (array_keys(SurveiMitra::BUTIR) as $b) {
            $skor[$b] = (int) $data['skor'][$b];
        }

        // Tombol kirim yang tertekan dua kali memakai kunci yang sama → tetap satu jawaban.
        SurveiMitra::createOrFirst(['kunci' => $data['kunci']], [
            ...collect($data)->except(['kunci', 'prodi', 'skor'])->all(),
            'bahasa' => $bahasa,
            'negara' => SurveiMitra::negaraBaku($data['negara']),
            'prodi_id' => $data['prodi'] === 'beberapa' ? null : (int) $data['prodi'],
            'skor' => $skor,
        ]);

        return redirect()->to($kembali)->with('survei_terkirim', $data['kategori']);
    }
}
