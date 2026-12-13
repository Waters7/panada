<?php

namespace App\Http\Controllers;

use App\Models\Lulusan;
use App\Models\PermintaanBantuan;
use App\Models\Prodi;
use App\Support\Normalisasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Halaman bantuan publik: siapa saja (termasuk yang tidak bisa masuk) dapat mengirim permintaan bantuan. */
class BantuanController extends Controller
{
    public function form(Request $request): View
    {
        return view('publik.bantuan', [
            'semuaProdi' => Prodi::orderBy('urutan')->orderBy('id')->get(['id', 'nama_singkat', 'kelas']),
            'kategoriAwal' => array_key_exists((string) $request->query('masalah'), PermintaanBantuan::KATEGORI) ? $request->query('masalah') : null,
            'terkirim' => session('bantuan_terkirim'),
            // Permintaan milik lulusan yang masuk, dan hasil cek nomor tiket (tanpa masuk).
            'milik' => ($l = auth('lulusan')->user())
                ? PermintaanBantuan::milik($l)->with('tindakLanjut')->latest()->get() : collect(),
            'dicek' => session('bantuan_dicek') ? PermintaanBantuan::with('tindakLanjut')->find(session('bantuan_dicek')) : null,
        ]);
    }

    /** Lihat tindak lanjut tanpa masuk: nomor permintaan + NIM harus cocok. */
    public function cek(Request $request): RedirectResponse
    {
        $kode = strtoupper(preg_replace('/\s+/', '', (string) $request->input('kode')));
        $nim = Normalisasi::nim((string) $request->input('nim_cek'));
        $p = $kode !== '' && $nim !== '' ? PermintaanBantuan::where('kode', $kode)->where('nim', $nim)->first() : null;
        if (! $p) {
            return redirect()->to(route('bantuan').'#cek')->withInput($request->only('kode', 'nim_cek'))
                ->withErrors(['kode' => 'Nomor permintaan dan NIM tidak cocok. Periksa lagi nomor BTN-… dan NIM Anda.'], 'cek');
        }

        return redirect()->to(route('bantuan').'#cek')->with('bantuan_dicek', $p->id);
    }

    public function kirim(Request $request): RedirectResponse
    {
        // Kolom jebakan bot: manusia tidak melihat/mengisinya.
        if (filled($request->input('situs'))) {
            return redirect()->route('bantuan')->with('bantuan_terkirim', 'BTN-DITERIMA');
        }

        $request->merge([
            'nim' => Normalisasi::nim((string) $request->input('nim')),
            'no_wa' => $request->filled('no_wa') ? (Normalisasi::wa($request->input('no_wa')) ?? $request->input('no_wa')) : null,
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
        ]);

        $data = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:150'],
            'nim' => ['required', 'string', 'min:5', 'max:30'],
            'prodi_id' => ['nullable', 'integer', Rule::exists('prodi', 'id')],
            'kategori' => ['required', Rule::in(array_keys(PermintaanBantuan::KATEGORI))],
            'pesan' => ['required', 'string', 'min:10', 'max:2000'],
            'no_wa' => ['nullable', 'required_without:email', 'regex:/^628\d{7,11}$/'],
            'email' => ['nullable', 'required_without:no_wa', 'email', 'max:150'],
        ], [
            'nama.required' => 'Tulis nama lengkap Anda.',
            'nim.required' => 'Tulis NIM Anda.',
            'kategori.required' => 'Pilih jenis masalah.',
            'pesan.required' => 'Ceritakan masalahnya.',
            'pesan.min' => 'Ceritakan masalahnya sedikit lebih jelas (minimal 10 huruf).',
            'no_wa.required_without' => 'Isi nomor WhatsApp atau email agar petugas bisa membalas.',
            'email.required_without' => 'Isi nomor WhatsApp atau email agar petugas bisa membalas.',
            'no_wa.regex' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.',
            'email.email' => 'Alamat email tidak valid.',
        ]);

        $lulusan = Lulusan::with('prodi:id,jurusan_id')->where('nim', $data['nim'])->first(['id', 'prodi_id']);
        $prodi = $lulusan?->prodi ?? (isset($data['prodi_id']) ? Prodi::find($data['prodi_id']) : null);

        $p = PermintaanBantuan::create([
            ...$data,
            'nama' => trim(preg_replace('/\s+/', ' ', $data['nama'])),
            'pesan' => trim($data['pesan']),
            'kode' => PermintaanBantuan::kodeBaru(),
            'lulusan_id' => $lulusan?->id,
            'prodi_id' => $prodi?->id,
            'jurusan_id' => $prodi?->jurusan_id,
        ]);

        return redirect()->route('bantuan')->with('bantuan_terkirim', $p->kode);
    }
}
