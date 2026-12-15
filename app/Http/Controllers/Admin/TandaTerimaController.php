<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TahapIjazah;
use App\Http\Controllers\Controller;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Models\TandaTerimaIjazah;
use App\Models\User;
use App\Services\TandaTerimaPdf;
use App\Services\TandaTerimaService;
use App\Support\Normalisasi;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tanda terima ijazah (SPEC Modul 6). Hanya super admin & admin direktorat (aturan 6: tahap setelah Tercetak).
 * Mode loket: lulusan/wakil mengisi di tablet petugas lalu kedua pihak tanda tangan.
 * Mode wisuda: admin mengisi atas nama lulusan dengan bukti daftar terima wisuda.
 */
class TandaTerimaController extends Controller
{
    public function __construct(private TandaTerimaService $service) {}

    public function form(Request $r): View
    {
        $nim = Normalisasi::nim((string) $r->query('nim', ''));
        $l = $nim !== '' ? Lulusan::with('prodi.jurusan', 'gelombang', 'tandaTerima.petugas', 'cetak', 'pengisianTandaTerima')->where('nim', $nim)->first() : null;

        return view('admin.tanda-terima', [
            'nim' => $nim,
            'l' => $l,
            'alasan' => $l ? $this->service->alasanTidakBisa($l) : null,
            'siap' => Lulusan::with('prodi')->where('tahap', TahapIjazah::SiapDiambil->value)
                ->whereDoesntHave('masalah', fn ($m) => $m->where('status', 'terbuka'))
                ->orderBy('prodi_id')->orderBy('nama')->limit(200)->get(),
            'terbaru' => TandaTerimaIjazah::with('lulusan.prodi')->latest()->limit(10)->get(),
            'cara' => $r->old('cara', $r->query('cara', 'loket')) === 'wisuda' ? 'wisuda' : 'loket',
        ]);
    }

    public function simpan(Request $r, Lulusan $lulusan): RedirectResponse
    {
        $wisuda = $r->input('cara') === 'wisuda';
        // Isian dari HP lulusan (tautan/QR): penerima, wakil, berkas, dan TTD penerima diambil dari sana.
        $isian = ! $wisuda && $r->boolean('pakai_isian') ? $lulusan->pengisianTandaTerima : null;
        if ($isian) {
            $r->merge($isian->only(['penerima', 'nama_wakil', 'hubungan_wakil', 'hp_wakil']));
        }
        $wakil = ! $wisuda && $r->input('penerima') === 'wakil';
        $berkas = ['nullable', 'file', 'mimes:jpeg,png,pdf', 'max:4096'];
        $ttd = ['string', 'starts_with:data:image/png;base64,', 'max:600000'];
        $tt = config('panada.tanda_terima');

        $v = validator($r->all(), [
            'cara' => ['required', Rule::in(['loket', 'wisuda'])],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', 'date_format:H:i'],
            'alasan_koreksi_tanggal' => ['nullable', 'string', 'max:200'],
            'penerima' => [Rule::requiredIf(! $wisuda), 'nullable', Rule::in(['sendiri', 'wakil'])],
            'nama_wakil' => [Rule::requiredIf($wakil), 'nullable', 'string', 'max:120'],
            'hubungan_wakil' => [Rule::requiredIf($wakil), 'nullable', Rule::in($tt['hubungan_wakil'])],
            'hp_wakil' => [Rule::requiredIf($wakil), 'nullable', 'string', 'max:20'],
            'surat_kuasa' => [Rule::requiredIf($wakil && ! $isian?->surat_kuasa_path), ...$berkas],
            'ktp_wakil' => [Rule::requiredIf($wakil && ! $isian?->ktp_wakil_path), ...$berkas],
            'acara_wisuda' => [Rule::requiredIf($wisuda), 'nullable', 'string', 'max:150'],
            'bukti_wisuda' => [Rule::requiredIf($wisuda), ...$berkas],
            'dokumen' => ['required', 'array', 'min:1'],
            'dokumen.*' => [Rule::in(array_keys($tt['dokumen']))],
            'pemeriksaan' => ['accepted'],
            'ttd_penerima' => [Rule::requiredIf(! $wisuda && ! $isian), 'nullable', ...$ttd],
            'ttd_petugas' => ['required', ...$ttd],
            'foto' => ['nullable', 'image', 'max:4096'],
        ], [
            'tanggal.required' => 'Tanggal diterima wajib diisi.',
            'jam.required' => 'Jam diterima wajib diisi.',
            'jam.date_format' => 'Jam diterima harus format JJ:MM.',
            'penerima.required' => 'Pilih ijazah diambil sendiri atau diwakilkan.',
            'nama_wakil.required' => 'Nama wakil wajib diisi.',
            'hubungan_wakil.required' => 'Hubungan wakil wajib dipilih.',
            'hp_wakil.required' => 'Nomor HP wakil wajib diisi.',
            'surat_kuasa.required' => 'Unggah surat kuasa bermeterai.',
            'ktp_wakil.required' => 'Unggah KTP wakil.',
            'acara_wisuda.required' => 'Nama acara wisuda wajib diisi.',
            'bukti_wisuda.required' => 'Unggah foto/scan daftar terima wisuda yang ditandatangani lulusan.',
            '*.mimes' => 'Berkas harus JPG, PNG, atau PDF.',
            '*.max' => 'Berkas maksimal 4 MB.',
            'dokumen.required' => 'Centang dokumen yang diterima.',
            'pemeriksaan.accepted' => 'Centang pernyataan pemeriksaan.',
            'ttd_penerima.required' => 'Tanda tangan penerima belum dibuat.',
            'ttd_petugas.required' => 'Tanda tangan petugas belum dibuat.',
            '*.starts_with' => 'Tanda tangan tidak terbaca. Ulangi.',
        ]);

        $v->after(function (Validator $v) use ($r, $wisuda, $wakil, $tt) {
            if ($v->errors()->hasAny(['tanggal', 'jam'])) {
                return;
            }
            $waktu = CarbonImmutable::createFromFormat('Y-m-d H:i', $r->input('tanggal').' '.$r->input('jam'));
            if ($waktu->gt(now()->addMinutes(5))) {
                $v->errors()->add('tanggal', 'Tanggal dan jam diterima tidak boleh di masa depan.');
            }
            if (! $wisuda && abs($waktu->diffInMinutes(now())) > $tt['toleransi_menit'] && blank($r->input('alasan_koreksi_tanggal'))) {
                $v->errors()->add('alasan_koreksi_tanggal', 'Waktu diterima berbeda dari sekarang. Tulis alasan (mis. serah terima dicatat menyusul).');
            }
            foreach ($tt['dokumen_wajib'] as $k) {
                if (! in_array($k, (array) $r->input('dokumen', []), true)) {
                    $v->errors()->add('dokumen', $tt['dokumen'][$k].' wajib ada dalam dokumen yang diterima.');
                }
            }
            if ($wakil && ! Normalisasi::wa((string) $r->input('hp_wakil'))) {
                $v->errors()->add('hp_wakil', 'Nomor HP wakil harus format 08… atau +62…');
            }
        });

        $data = $v->validate();
        $data['diterima_at'] = CarbonImmutable::createFromFormat('Y-m-d H:i', $data['tanggal'].' '.$data['jam']);
        if ($wakil) {
            $data['hp_wakil'] = Normalisasi::wa($data['hp_wakil']);
        }
        if ($wisuda) {
            $data['alasan_koreksi_tanggal'] = null;
        }
        if ($isian) {
            $data['ttd_penerima_path'] = $isian->ttd_penerima_path;
            $data['surat_kuasa_path'] = $r->hasFile('surat_kuasa') ? null : $isian->surat_kuasa_path;
            $data['ktp_wakil_path'] = $r->hasFile('ktp_wakil') ? null : $isian->ktp_wakil_path;
        }

        $hasil = $this->service->simpan($lulusan, $data, [
            'surat_kuasa' => $r->file('surat_kuasa'),
            'ktp_wakil' => $r->file('ktp_wakil'),
            'bukti_wisuda' => $r->file('bukti_wisuda'),
            'foto' => $r->file('foto'),
        ], $this->petugas($r));

        return redirect()->route('admin.tanda-terima', ['nim' => $lulusan->nim])
            ->with('pesan', "{$lulusan->nama} menerima ijazah pada ".TandaTerimaService::waktu($hasil->diterima_at).'. Tahap: Diterima.');
    }

    public function pdf(TandaTerimaIjazah $tandaTerima, TandaTerimaPdf $pdf): Response
    {
        return response($pdf->buat($tandaTerima), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="tanda-terima-'.$tandaTerima->lulusan->nim.'.pdf"',
        ]);
    }

    /** Berkas pendukung: surat kuasa, KTP wakil, bukti wisuda, foto serah terima. */
    public function berkas(TandaTerimaIjazah $tandaTerima, string $jenis): StreamedResponse
    {
        $path = match ($jenis) {
            'surat-kuasa' => $tandaTerima->surat_kuasa_path,
            'ktp-wakil' => $tandaTerima->ktp_wakil_path,
            'bukti-wisuda' => $tandaTerima->bukti_wisuda_path,
            'foto' => $tandaTerima->foto_path,
            default => null,
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    /** Berkas isian HP lulusan: TTD penerima, surat kuasa, KTP wakil. */
    public function berkasIsian(Lulusan $lulusan, string $jenis): StreamedResponse
    {
        $isian = $lulusan->pengisianTandaTerima;
        $path = match ($jenis) {
            'ttd' => $isian?->ttd_penerima_path,
            'surat-kuasa' => $isian?->surat_kuasa_path,
            'ktp-wakil' => $isian?->ktp_wakil_path,
            default => null,
        };
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    /** Lembar QR isi tanda terima per lulusan (siap diambil), untuk dicetak/dibagikan; plus satu QR umum loket. */
    public function qr(Request $r): View
    {
        $daftar = Lulusan::with('prodi:id,nama_singkat,urutan', 'pengisianTandaTerima:id,lulusan_id')
            ->where('tahap', TahapIjazah::SiapDiambil->value)
            ->when($r->filled('prodi'), fn ($q) => $q->where('prodi_id', (int) $r->query('prodi')))
            ->when($r->filled('nim'), fn ($q) => $q->where('nim', Normalisasi::nim((string) $r->query('nim'))))
            ->get()->sortBy(fn ($l) => sprintf('%05d %s', $l->prodi->urutan, mb_strtolower($l->nama)))->values();

        return view('admin.tanda-terima-qr', [
            'daftar' => $daftar,
            'semuaProdi' => Prodi::orderBy('urutan')->get(['id', 'nama_singkat']),
            'prodi' => (string) $r->query('prodi', ''),
        ]);
    }

    private function petugas(Request $r): User
    {
        return $r->user('web');
    }
}
