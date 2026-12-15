<?php

namespace App\Http\Controllers\Lulusan;

use App\Http\Controllers\Controller;
use App\Models\Lulusan;
use App\Services\TandaTerimaService;
use App\Support\Normalisasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Lulusan mengisi tanda terima dari HP sendiri (tautan/QR per lulusan). Isian ini belum mengubah tahap:
 * petugas melengkapi dokumen, waktu, dan tanda tangan petugas di loket, baru tahap menjadi Diterima (aturan 5 & 7).
 */
class TandaTerimaLulusanController extends Controller
{
    public function __construct(private TandaTerimaService $service) {}

    /** /terima/{nim}: arahkan ke formulir; bila belum masuk (atau masuk sebagai lulusan lain), ke halaman masuk dengan NIM terisi. */
    public function tautan(Request $r, ?string $nim = null): RedirectResponse
    {
        $nim = $nim ? Normalisasi::nim($nim) : null;
        $sekarang = Auth::guard('lulusan')->user();
        if ($sekarang && $nim && $sekarang->nim !== $nim) {
            Auth::guard('lulusan')->logout();   // HP bersama di loket: jangan isi atas nama orang lain
            $sekarang = null;
        }
        if ($sekarang) {
            return redirect()->route('lulusan.isi-tanda-terima');
        }
        $r->session()->put('url.intended', route('lulusan.isi-tanda-terima'));

        return redirect()->route('lulusan.masuk', array_filter(['nim' => $nim]));
    }

    public function form(Request $r): View
    {
        $l = $this->lulusan($r)->load('prodi', 'tandaTerima', 'pengisianTandaTerima');

        return view('lulusan.isi-tanda-terima', [
            'l' => $l,
            'alasan' => $l->tandaTerima ? null : $this->service->alasanTidakBisa($l),
            'isian' => $l->pengisianTandaTerima,
            'tt' => config('panada.tanda_terima'),
        ]);
    }

    public function simpan(Request $r): RedirectResponse
    {
        $l = $this->lulusan($r);
        abort_if($l->tandaTerima()->exists() || $this->service->alasanTidakBisa($l), 409, 'Tanda terima belum bisa diisi.');
        $lama = $l->pengisianTandaTerima;
        $wakil = $r->input('penerima') === 'wakil';
        $berkas = ['file', 'mimes:jpeg,png,pdf', 'max:4096'];

        $data = $r->validate([
            'penerima' => ['required', Rule::in(['sendiri', 'wakil'])],
            'nama_wakil' => [Rule::requiredIf($wakil), 'nullable', 'string', 'max:120'],
            'hubungan_wakil' => [Rule::requiredIf($wakil), 'nullable', Rule::in(config('panada.tanda_terima.hubungan_wakil'))],
            'hp_wakil' => [Rule::requiredIf($wakil), 'nullable', 'string', 'max:20'],
            'surat_kuasa' => [Rule::requiredIf($wakil && ! $lama?->surat_kuasa_path), 'nullable', ...$berkas],
            'ktp_wakil' => [Rule::requiredIf($wakil && ! $lama?->ktp_wakil_path), 'nullable', ...$berkas],
            'pemeriksaan' => ['accepted'],
            'ttd_penerima' => ['required', 'string', 'starts_with:data:image/png;base64,', 'max:600000'],
        ], [
            'penerima.required' => 'Pilih ijazah diambil sendiri atau diwakilkan.',
            'nama_wakil.required' => 'Nama wakil wajib diisi.',
            'hubungan_wakil.required' => 'Hubungan wakil wajib dipilih.',
            'hp_wakil.required' => 'Nomor HP wakil wajib diisi.',
            'surat_kuasa.required' => 'Unggah surat kuasa bermeterai.',
            'ktp_wakil.required' => 'Unggah KTP wakil.',
            '*.mimes' => 'Berkas harus JPG, PNG, atau PDF.',
            '*.max' => 'Berkas maksimal 4 MB.',
            'pemeriksaan.accepted' => 'Centang pernyataan pemeriksaan.',
            'ttd_penerima.required' => 'Tanda tangan belum dibuat.',
            'ttd_penerima.starts_with' => 'Tanda tangan tidak terbaca. Ulangi.',
        ]);
        if ($wakil && ! Normalisasi::wa((string) $data['hp_wakil'])) {
            return back()->withInput()->withErrors(['hp_wakil' => 'Nomor HP wakil harus format 08… atau +62…']);
        }

        $folder = "tanda-terima/{$l->id}/isian-".now()->format('YmdHis');
        Storage::disk('local')->put($ttd = "{$folder}/ttd-penerima.png", base64_decode(Str::after($data['ttd_penerima'], 'base64,')));

        $l->pengisianTandaTerima()->updateOrCreate([], [
            'penerima' => $wakil ? 'wakil' : 'sendiri',
            'nama_wakil' => $wakil ? trim($data['nama_wakil']) : null,
            'hubungan_wakil' => $wakil ? $data['hubungan_wakil'] : null,
            'hp_wakil' => $wakil ? Normalisasi::wa($data['hp_wakil']) : null,
            'surat_kuasa_path' => $wakil ? ($r->file('surat_kuasa')?->store($folder, 'local') ?? $lama?->surat_kuasa_path) : null,
            'ktp_wakil_path' => $wakil ? ($r->file('ktp_wakil')?->store($folder, 'local') ?? $lama?->ktp_wakil_path) : null,
            'ttd_penerima_path' => $ttd,
            'pemeriksaan_ok' => true,
        ]);
        $l->catat('Mengisi tanda terima dari HP', $l->pelaku(), ['penerima' => $wakil ? 'wakil' : 'sendiri']);

        return redirect()->route('lulusan.isi-tanda-terima')->with('pesan', 'Tanda terima tersimpan. Tunjukkan halaman ini kepada petugas loket untuk menyelesaikan serah terima.');
    }

    private function lulusan(Request $r): Lulusan
    {
        return $r->user('lulusan');
    }
}
