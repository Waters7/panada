<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TahapIjazah;
use App\Http\Controllers\Controller;
use App\Models\GelombangYudisium;
use App\Models\Lulusan;
use App\Models\Prodi;
use App\Services\TandaTerimaService;
use App\Support\TahunAktif;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tanda terima wisuda massal (aturan 5 & 7): ijazah yang sudah diserahkan saat wisuda dicatat Diterima sekaligus,
 * dengan satu unggahan daftar terima wisuda bertanda tangan, tanggal & jam diterima, dan TTD petugas.
 * Lulusan yang belum Siap diambil (mis. belum ada PIN / belum dicetak) tidak bisa dipilih dan ditampilkan alasannya.
 */
class TandaTerimaMassalController extends Controller
{
    public function __construct(private TandaTerimaService $service) {}

    public function form(Request $r): View
    {
        $gel = GelombangYudisium::find($r->integer('gel')) ?? GelombangYudisium::whereYear('tanggal_lulus', TahunAktif::ambil())->orderBy('tanggal_lulus')->first()
            ?? GelombangYudisium::orderBy('tanggal_lulus')->first();
        $semua = $gel ? Lulusan::with('prodi')->where('gelombang_id', $gel->id)
            ->when($r->integer('prodi'), fn ($q, $p) => $q->where('prodi_id', $p))->get()
            ->sortBy([fn ($a, $b) => $a->prodi->urutan <=> $b->prodi->urutan, fn ($a, $b) => strcmp($a->nama, $b->nama)])->values() : collect();
        $alasan = $semua->mapWithKeys(fn ($l) => [$l->id => $this->service->alasanTidakBisa($l)]);

        return view('admin.tanda-terima-massal', [
            'gel' => $gel,
            'semuaGelombang' => GelombangYudisium::orderByDesc('tanggal_lulus')->get(),
            'semuaProdi' => $gel ? Prodi::whereIn('id', Lulusan::where('gelombang_id', $gel->id)->distinct()->pluck('prodi_id'))->orderBy('urutan')->get() : collect(),
            'prodi' => $r->integer('prodi') ?: null,
            'bisa' => $semua->filter(fn ($l) => $alasan[$l->id] === null)->values(),
            'tidak' => $semua->filter(fn ($l) => $alasan[$l->id] !== null && $l->tahap !== TahapIjazah::Diterima)->values(),
            'sudah' => $semua->where('tahap', TahapIjazah::Diterima)->count(),
            'alasan' => $alasan,
        ]);
    }

    public function simpan(Request $r): RedirectResponse
    {
        $tt = config('panada.tanda_terima');
        $data = $r->validate([
            'gelombang_id' => ['required', 'exists:gelombang_yudisium,id'],
            'ids' => ['required', 'array', 'min:1', 'max:600'],
            'ids.*' => ['integer'],
            'acara_wisuda' => ['required', 'string', 'max:150'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'jam' => ['required', 'date_format:H:i'],
            'bukti_wisuda' => ['required', 'file', 'mimes:jpeg,png,pdf', 'max:20480'],
            'dokumen' => ['required', 'array', 'min:1'],
            'dokumen.*' => [Rule::in(array_keys($tt['dokumen']))],
            'ttd_petugas' => ['required', 'string', 'starts_with:data:image/png;base64,', 'max:600000'],
            'kirim_email' => ['nullable', 'boolean'],
        ], [
            'ids.required' => 'Centang minimal satu lulusan.',
            'acara_wisuda.required' => 'Nama acara wisuda wajib diisi.',
            'tanggal.required' => 'Tanggal diterima wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal diterima tidak boleh setelah hari ini.',
            'jam.required' => 'Jam diterima wajib diisi.',
            'bukti_wisuda.required' => 'Unggah scan/foto daftar terima wisuda yang ditandatangani lulusan.',
            'bukti_wisuda.mimes' => 'Daftar terima harus PDF, JPG, atau PNG.',
            'bukti_wisuda.max' => 'Daftar terima maksimal 20 MB.',
            'dokumen.required' => 'Centang dokumen yang diterima.',
            'ttd_petugas.required' => 'Tanda tangan petugas belum dibuat.',
        ]);
        foreach ($tt['dokumen_wajib'] as $k) {
            if (! in_array($k, $data['dokumen'], true)) {
                return back()->withInput()->withErrors(['dokumen' => $tt['dokumen'][$k].' wajib ada dalam dokumen yang diterima.']);
            }
        }

        $daftar = Lulusan::where('gelombang_id', $data['gelombang_id'])->whereIn('id', $data['ids'])->get();
        $hasil = $this->service->simpanMassalWisuda($daftar, [
            'diterima_at' => Carbon::createFromFormat('Y-m-d H:i', "{$data['tanggal']} {$data['jam']}"),
            'acara_wisuda' => trim($data['acara_wisuda']),
            'dokumen' => $data['dokumen'],
            'ttd_petugas' => $data['ttd_petugas'],
            'kirim_email' => (bool) ($data['kirim_email'] ?? false),
        ], $r->file('bukti_wisuda'), $r->user());

        activity()->causedBy($r->user())->withProperties(['gelombang_id' => $data['gelombang_id'], 'jumlah' => $hasil['ok'], 'dilewati' => $hasil['dilewati']])
            ->log('Tanda terima wisuda massal');

        return redirect()->route('admin.tanda-terima.massal', ['gel' => $data['gelombang_id']])
            ->with('pesan', "{$hasil['ok']} ijazah dicatat Diterima (diberikan saat wisuda).".($hasil['dilewati'] ? ' '.count($hasil['dilewati']).' dilewati.' : ''));
    }
}
