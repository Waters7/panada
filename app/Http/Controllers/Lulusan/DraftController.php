<?php

namespace App\Http\Controllers\Lulusan;

use App\Enums\TahapIjazah;
use App\Http\Controllers\Controller;
use App\Models\DraftTampilan;
use App\Models\Lulusan;
use App\Services\DraftQuota;
use App\Services\DraftRenderer;
use App\Services\Kontak;
use App\Services\LembarVerifikasiPdf;
use App\Services\TandaTerimaPdf;
use App\Services\VerifikasiDraftService;
use App\Support\Normalisasi;
use App\Support\Qr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Alur draft lulusan (M2): gerbang kuota → buka draft (memakai kuota) → draft berwatermark (gambar server)
 * + formulir verifikasi → kirim → lembar verifikasi PDF ber-QR.
 */
class DraftController extends Controller
{
    public function __construct(private DraftQuota $kuota) {}

    private function lulusan(Request $request): Lulusan
    {
        /** @var Lulusan $l */
        $l = $request->user('lulusan');

        return $l->loadMissing('prodi.jurusan', 'gelombang');
    }

    /** Tampilan draft yang masih aktif untuk token sesi ini (≤ N menit). */
    private function tampilanAktif(Request $request, Lulusan $l): ?DraftTampilan
    {
        $token = $request->session()->get('draft_token');
        if (! $token) {
            return null;
        }

        return $l->tampilanDraft()
            ->where('token', $token)
            ->where('dibuka_at', '>', now()->subMinutes((int) config('panada.draft.segarkan_menit', 10)))
            ->latest('dibuka_at')
            ->first();
    }

    /**
     * Tampilan terakhir milik sesi ini, tanpa batas waktu. Formulir verifikasi tetap terbuka selama sesi
     * memegangnya, agar gagal validasi / kembali dari kamera saat memilih pas foto tidak memaksa lulusan
     * menekan "Buka Draft" lagi (yang memakai kuota). Gambar draft tetap dibatasi tampilanAktif().
     */
    private function tampilanSesi(Request $request, Lulusan $l): ?DraftTampilan
    {
        $token = $request->session()->get('draft_token');
        $terakhir = $token ? $l->tampilanDraft()->latest('dibuka_at')->first() : null;

        return $terakhir && hash_equals($terakhir->token, $token) ? $terakhir : null;
    }

    public function show(Request $request): View
    {
        $l = $this->lulusan($request);
        $terkirim = $l->tahap->minimal(TahapIjazah::DikirimLulusan);
        $aktif = $terkirim ? null : $this->tampilanAktif($request, $l);
        $formulir = $terkirim ? null : ($aktif ?? $this->tampilanSesi($request, $l));
        $v = $terkirim ? $l->verifikasiTerakhir : null;
        $kembali = $l->keputusanJurusan()->first();

        return view('lulusan.draft', [
            'l' => $l,
            'sisa' => $this->kuota->sisa($l),
            'draftSiap' => $l->gelombang->draftSiap(),
            'dipakai' => $l->tampilanDraft()->count(),
            'terkirim' => $terkirim,
            'aktif' => $aktif,
            'formulir' => $formulir,
            'v' => $v,
            'qr' => $v ? Qr::svg(route('admin.kode', $v->kode_verifikasi), 132) : null,
            'dikembalikan' => ! $terkirim && $kembali?->keputusan === 'kembalikan' ? $kembali : null,
            'masalah' => $l->masalah()->where('status', 'terbuka')->get(),
            'riwayat' => $l->riwayat()->whereNotNull('tahap_ke')->get(),
            'saranEmail' => null,
            'tracer' => $l->tracerTerakhir(),
        ]);
    }

    /** Lulusan memperbarui email/WA (dipakai pengingat tracer dan pemberitahuan ijazah). */
    public function kontak(Request $request): RedirectResponse
    {
        $l = $this->lulusan($request);
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:120', function ($a, $v, $gagal) {
                if (! Kontak::emailValid($v)) {
                    $gagal('Periksa ejaan domain email (mis. gmail.com).');
                }
            }],
            'no_wa' => ['required', 'string', function ($a, $v, $gagal) {
                if (! Kontak::waValid($v)) {
                    $gagal('Nomor WhatsApp harus format 08… atau +62… (10–13 digit).');
                }
            }],
        ], [
            'email.required' => 'Email aktif wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
        ]);
        $l->update(['email' => strtolower(trim($data['email'])), 'no_wa' => Kontak::wa($data['no_wa'])]);

        return back()->with('pesan', 'Kontak diperbarui.')->withFragment('tracer');
    }

    public function buka(Request $request): RedirectResponse
    {
        $request->validate(['siap' => ['accepted']], ['siap.accepted' => 'Centang dulu bahwa KTP dan ijazah terakhir sudah disiapkan.']);
        $l = $this->lulusan($request);

        if ($l->tahap->minimal(TahapIjazah::DikirimLulusan)) {
            return redirect()->route('lulusan.draft');
        }
        if (! $l->gelombang->draftSiap()) {
            return redirect()->route('lulusan.draft')->withErrors(['siap' => 'Draft ijazah gelombang Anda belum dibuka.']);
        }

        $token = $request->session()->get('draft_token') ?? Str::random(48);
        $request->session()->put('draft_token', $token);

        $this->kuota->buka($l, $token, $request->ip(), $request->userAgent());

        return redirect()->route('lulusan.draft');
    }

    /** Gambar draft (PNG). Hanya untuk tampilan aktif milik sesi ini; tidak di-cache. */
    public function gambar(Request $request): Response
    {
        $l = $this->lulusan($request);
        abort_unless($this->tampilanAktif($request, $l), 403, 'Tampilan draft sudah berakhir. Buka draft lagi.');

        return response(app(DraftRenderer::class)->png($l), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, private',
            'Content-Disposition' => 'inline; filename="draft.png"',
        ]);
    }

    public function kirim(Request $request, VerifikasiDraftService $service): RedirectResponse
    {
        $l = $this->lulusan($request);
        abort_if($l->tahap->minimal(TahapIjazah::DikirimLulusan), 409, 'Verifikasi sudah dikirim.');
        abort_unless($l->tampilanDraft()->exists(), 403, 'Buka draft terlebih dahulu.');

        $ttd = ['required', 'string', 'starts_with:data:image/png;base64,', 'max:600000'];
        $f = config('panada.foto');
        $aturan = [
            'pernyataan' => ['accepted'],
            'judul_tugas_akhir' => ['required', 'string', 'min:10', 'max:500'],
            'email' => ['required', 'email:rfc', 'max:120', 'confirmed'],
            'no_wa' => ['required', 'string', function ($a, $v, $gagal) {
                if (! Normalisasi::wa($v)) {
                    $gagal('Nomor WhatsApp harus format 08… atau +62… (10–13 digit).');
                }
            }],
            'foto' => ['required', 'image', 'mimes:jpeg,png', 'max:'.$f['maks_kb'], Rule::dimensions()->minWidth($f['min_lebar'])->minHeight($f['min_tinggi'])],
        ];
        $pesan = [
            'pernyataan.accepted' => 'Centang pernyataan sebelum mengirim.',
            'judul_tugas_akhir.required' => 'Judul tugas akhir wajib diisi (untuk buku alumni).',
            'judul_tugas_akhir.min' => 'Judul tugas akhir terlalu pendek; tulis lengkap sesuai lembar pengesahan.',
            'judul_tugas_akhir.max' => 'Judul tugas akhir maksimal 500 karakter.',
            'email.required' => 'Email aktif wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.confirmed' => 'Ulangi email harus sama.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'foto.required' => 'Pas foto wajib diunggah.',
            'foto.image' => 'Pas foto harus berupa gambar.',
            'foto.mimes' => 'Pas foto harus JPG atau PNG.',
            'foto.max' => 'Pas foto maksimal 2 MB.',
            'foto.dimensions' => "Pas foto minimal {$f['min_lebar']}×{$f['min_tinggi']} piksel.",
        ];
        foreach (['nama' => 'nama', 'nim' => 'NIM', 'ttl' => 'tempat dan tanggal lahir'] as $k => $label) {
            $aturan["{$k}_ok"] = ['required', 'boolean'];
            $aturan["{$k}_benar"] = ["required_if:{$k}_ok,0", 'nullable', 'string', 'max:200'];
            $aturan["bukti_{$k}"] = ["required_if:{$k}_ok,0", 'nullable', 'file', 'mimes:jpeg,png,pdf', 'max:4096'];
            $aturan["ttd_{$k}"] = $ttd;
            $pesan["{$k}_ok.required"] = "Pilih Sesuai atau Tidak sesuai untuk {$label}.";
            $pesan["{$k}_benar.required_if"] = "Tulis {$label} yang benar.";
            $pesan["bukti_{$k}.required_if"] = 'Unggah foto KTP atau ijazah terakhir sebagai bukti.';
            $pesan["bukti_{$k}.mimes"] = 'Bukti harus JPG, PNG, atau PDF.';
            $pesan["bukti_{$k}.max"] = 'Bukti maksimal 4 MB.';
            $pesan["ttd_{$k}.required"] = "Tanda tangan untuk {$label} belum dibuat.";
            $pesan["ttd_{$k}.starts_with"] = "Tanda tangan untuk {$label} tidak terbaca. Ulangi.";
        }

        // NIK: kosong/tidak valid → wajib diisi; sudah ada → Sesuai / Tidak sesuai (+ NIK benar & foto KTP).
        $nikAda = (bool) Normalisasi::nik($l->nik);
        $request->merge(['nik_benar' => preg_replace('/\D/', '', (string) $request->input('nik_benar')), 'nik_benar_confirmation' => preg_replace('/\D/', '', (string) $request->input('nik_benar_confirmation'))]);
        $nikBaru = ['digits:16', 'confirmed', function ($a, $v, $gagal) use ($l) {
            if ($v && $v === $l->nik) {
                $gagal('NIK yang Anda tulis sama dengan NIK tercatat. Pilih "Sesuai" bila memang benar.');
            } elseif ($v && ($lain = Lulusan::cariNik($v)) && $lain->id !== $l->id) {
                $gagal('NIK ini sudah tercatat atas nama lulusan lain. Hubungi admin jurusan.');
            }
        }];
        if ($nikAda) {
            $aturan['nik_ok'] = ['required', 'boolean'];
            $aturan['nik_benar'] = array_merge(['required_if:nik_ok,0', 'nullable'], $nikBaru);
            $aturan['bukti_nik'] = ['required_if:nik_ok,0', 'nullable', 'file', 'mimes:jpeg,png,pdf', 'max:4096'];
        } else {
            $aturan['nik_benar'] = array_merge(['required'], $nikBaru);
        }
        $pesan += [
            'nik_ok.required' => 'Pilih Sesuai atau Tidak sesuai untuk NIK.',
            'nik_benar.required' => 'NIK wajib diisi (16 digit sesuai KTP).',
            'nik_benar.required_if' => 'Tulis NIK yang benar sesuai KTP.',
            'nik_benar.digits' => 'NIK harus 16 digit angka.',
            'nik_benar.confirmed' => 'Ulangi NIK harus sama.',
            'bukti_nik.required_if' => 'Unggah foto KTP sebagai bukti NIK.',
            'bukti_nik.mimes' => 'Bukti harus JPG, PNG, atau PDF.',
            'bukti_nik.max' => 'Bukti maksimal 4 MB.',
        ];

        $data = $request->validate($aturan, $pesan);
        $data['nik_status'] = ! $nikAda ? 'diisi' : ($data['nik_ok'] ? 'sesuai' : 'koreksi');

        $bukti = [];
        foreach (['nama', 'nim', 'ttl', 'nik'] as $k) {
            $bukti[$k] = $request->file("bukti_{$k}");
        }

        $service->simpan($l, $data, $bukti, $request->file('foto'), $request->ip());
        $request->session()->forget('draft_token');

        return redirect()->route('lulusan.draft')->with('pesan', 'Verifikasi terkirim. Unduh dan cetak lembar verifikasi, lalu serahkan ke admin jurusan.');
    }

    /** PDF tanda terima milik lulusan yang masuk (setelah tahap Diterima). */
    public function tandaTerima(Request $request, TandaTerimaPdf $pdf): Response
    {
        $tt = $this->lulusan($request)->tandaTerima;
        abort_unless($tt, 404, 'Tanda terima belum ada.');

        return response($pdf->buat($tt), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="tanda-terima-'.$tt->lulusan->nim.'.pdf"',
        ]);
    }

    public function lembar(Request $request, LembarVerifikasiPdf $pdf): Response
    {
        $l = $this->lulusan($request);
        $v = $l->verifikasiTerakhir;
        abort_unless($v && $l->tahap->minimal(TahapIjazah::DikirimLulusan), 404);

        return response($pdf->buat($l, $v), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="lembar-verifikasi-'.$l->nim.'.pdf"',
        ]);
    }

    public function foto(Request $request): StreamedResponse
    {
        $l = $this->lulusan($request);
        abort_unless($l->foto_path && Storage::disk('local')->exists($l->foto_path), 404);

        return Storage::disk('local')->response($l->foto_path, headers: ['Cache-Control' => 'private, max-age=300']);
    }
}
