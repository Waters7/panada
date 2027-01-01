@php use App\Models\SurveiMitra as S; use App\Livewire\Admin\SurveiMitra as K; use App\Support\Tanggal; $tautan = route('survei-mitra'); @endphp
<div class="max-w-[1320px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Survei mitra luar negeri</h1>
        <p class="text-body mt-1 max-w-[820px]">Kepuasan institusi mitra terhadap mahasiswa magang dan lulusan. Diisi instansi lewat tautan atau QR, tanpa akun.</p>
    </div>
    @if (session('pesan'))<p class="ok" role="status">{{ session('pesan') }}</p>@endif

    <section class="card p-4 sm:p-5 grid sm:grid-cols-[140px_1fr] gap-4 items-center" aria-labelledby="svForm">
        <img src="{{ \App\Support\Qr::dataUri($tautan, 140) }}" alt="QR formulir survei mitra" class="w-[140px] h-[140px] bg-white rounded-lg p-1">
        <div class="space-y-2 min-w-0" x-data="{ disalin: false }">
            <h2 id="svForm" class="font-head font-extrabold text-[18px]">Formulir untuk instansi, tahun {{ S::tahunBerjalan() }}
                <span @class(['pill ml-1', 'bg-teal-soft text-teal-ink' => $dibuka, 'bg-warn-bg text-warn-ink' => ! $dibuka])>{{ $dibuka ? 'Dibuka' : 'Ditutup' }}</span></h2>
            <p class="text-[15px] break-all">{{ $tautan }}</p>
            <div class="flex flex-wrap gap-2.5">
                <button type="button" class="btn-outline btn-sm" x-on:click="navigator.clipboard.writeText(@js($tautan)).then(() => { disalin = true; setTimeout(() => disalin = false, 2000) })"><span x-text="disalin ? 'Tersalin' : 'Salin tautan'">Salin tautan</span></button>
                <a href="{{ route('admin.survei.qr') }}" target="_blank" class="btn-outline btn-sm">Cetak / unduh QR</a>
                @if ($dibuka || $kelola)<a href="{{ $tautan }}" target="_blank" class="btn-outline btn-sm">{{ $dibuka ? 'Buka formulir' : 'Pratinjau formulir' }}</a>@endif
                @if ($kelola)<button type="button" wire:click="ubahStatus" class="{{ $dibuka ? 'btn-outline' : 'btn-primary' }} btn-sm" @if ($dibuka) wire:confirm="Tutup survei? Instansi tidak bisa mengirim jawaban sampai dibuka lagi." @endif>{{ $dibuka ? 'Tutup survei' : 'Buka survei' }}</button>@endif
            </div>
            @unless ($dibuka)<p class="text-[14px] text-muted">Instrumen perlu ditelaah dan disahkan pengelola mutu sebelum dipakai resmi. Setelah disahkan, buka survei lalu bagikan tautannya.</p>@endunless
        </div>
    </section>

    @if (! $adaData)
        <p class="card p-5 text-muted">Belum ada jawaban yang masuk.</p>
    @else
    <section class="card p-5 grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end" aria-label="Saringan">
        <div><label for="svKat" class="lbl">Kategori</label><select id="svKat" wire:model.live="kategori" class="field"><option value="">Semua</option>@foreach (S::KATEGORI as $k => $t)<option value="{{ $k }}">{{ $t[0] }}</option>@endforeach</select></div>
        <div><label for="svThn" class="lbl">Tahun pengisian</label><select id="svThn" wire:model.live="tahun" class="field"><option value="semua">Semua</option>@foreach ($daftarTahun as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select></div>
        <div><label for="svNeg" class="lbl">Negara</label><select id="svNeg" wire:model.live="negara" class="field"><option value="">Semua</option>@foreach ($daftarNegara as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></div>
        <div><label for="svPro" class="lbl">Program studi</label><select id="svPro" wire:model.live="prodi" class="field"><option value="">Semua</option>@foreach ($daftarProdi as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></div>
        <button type="button" wire:click="ekspor" class="btn-outline" @disabled($jawaban->isEmpty())>Ekspor Excel</button>
    </section>

    @if ($perTahun->count() > 1)
    <section class="card p-4 sm:p-5 space-y-4" aria-labelledby="svTahun">
        <div><h2 id="svTahun" class="font-head font-extrabold text-[18px]">Indeks Kepuasan dari tahun ke tahun</h2>
            <p class="text-[14px] text-muted">Semua jawaban, tidak mengikuti saringan.</p></div>
        @include('livewire.partials.batang-indeks', ['baris' => $perTahun, 'kunci' => 't'])
    </section>
    @endif

    @if ($jawaban->isEmpty())
        <div class="card p-5 space-y-3">
            <p class="text-body">{{ $tahun === 'semua' || $kategori.$negara.$prodi !== '' ? 'Tidak ada jawaban pada saringan ini.' : "Belum ada jawaban tahun {$tahun}. Bagikan tautan atau QR di atas kepada instansi." }}</p>
            @if ($tahun !== 'semua')<button type="button" wire:click="$set('tahun', 'semua')" class="btn-outline btn-sm">Lihat semua tahun</button>@endif
        </div>
    @else
    <dl class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="card p-4"><dt class="text-[15px] text-muted">Jawaban masuk</dt><dd class="font-head font-extrabold text-[28px]">{{ $ringkas['n'] }}</dd></div>
        <div class="card p-4"><dt class="text-[15px] text-muted">Indeks Kepuasan (butir 1–11)</dt><dd><span class="font-head font-extrabold text-[28px]">{{ S::persen($ringkas['ik']['indeks']) }}</span><span class="block text-[14px] text-muted">{{ $ringkas['ik']['valid'] }} jawaban valid</span></dd></div>
        <div class="card p-4"><dt class="text-[15px] text-muted">Kepuasan keseluruhan (butir 12)</dt><dd><span class="font-head font-extrabold text-[28px]">{{ S::persen($ringkas['keseluruhan']['indeks']) }}</span><span class="block text-[14px] text-muted">{{ $ringkas['keseluruhan']['valid'] }} jawaban valid</span></dd></div>
        <div class="card p-4"><dt class="text-[15px] text-muted">Bersedia menerima lagi</dt><dd class="text-[15px] mt-1">@foreach (S::BERSEDIA as $k => $t)<span class="block">{{ $t[0] }}: <b>{{ $bersedia[$k] ?? 0 }}</b></span>@endforeach</dd></div>
    </dl>

    <section class="card p-4 sm:p-5 space-y-4" aria-labelledby="svButir">
        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
            <div><h2 id="svButir" class="font-head font-extrabold text-[18px]">Sebaran jawaban per indikator</h2>
                <p class="text-[14px] text-muted">Angka di dalam batang = jumlah jawaban. Angka di kanan = indeks.</p></div>
            <ul class="flex flex-wrap gap-x-4 gap-y-1 text-[14px]" aria-label="Keterangan warna">
                @foreach (S::SKALA as $n => $t)<li class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="w-3.5 h-3.5 rounded-[3px]" style="background: var(--skala-{{ $n }})"></span>{{ $n }} {{ $t[0] }}</li>@endforeach
            </ul>
        </div>
        <ol class="space-y-3.5">
            @foreach ($butir as $b)
                <li wire:key="g{{ $b['no'] }}" class="grid grid-cols-[1fr_60px] lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_60px] gap-x-4 gap-y-1 items-center text-[15px]">
                    <span class="max-lg:col-span-2">{{ $b['no'] }}. {{ $b['label'] }}</span>
                    <div class="flex gap-[2px] h-7 rounded-[4px] overflow-hidden" role="img" aria-label="{{ collect(S::SKALA)->map(fn ($t, $n) => $t[0].': '.$b['sebaran'][$n])->implode(', ') }}">
                        @foreach (array_filter($b['sebaran']) as $n => $jml)
                            <span class="grid place-items-center min-w-[22px] text-[13px] font-bold hover:brightness-110" style="flex: {{ $jml }} 1 0%; background: var(--skala-{{ $n }}); color: var(--skala-{{ $n }}-t)" title="{{ S::SKALA[$n][0] }}: {{ $jml }} dari {{ $b['valid'] }} jawaban ({{ round($jml / $b['valid'] * 100) }}%)">{{ $jml }}</span>
                        @endforeach
                    </div>
                    <b class="text-right whitespace-nowrap">{{ S::persen($b['indeks']) }}</b>
                </li>
            @endforeach
        </ol>
        <details><summary class="cursor-pointer min-h-[44px] inline-flex items-center font-semibold text-teal-ink">Lihat sebagai tabel</summary>
        <div class="relative overflow-x-auto"><table class="tbl min-w-[680px]">
            <thead><tr><th class="w-12">No</th><th>Indikator</th><th>Jawaban valid</th><th>Rata-rata</th><th>Indeks</th></tr></thead>
            <tbody>@foreach ($butir as $b)<tr wire:key="b{{ $b['no'] }}"><td>{{ $b['no'] }}</td><td>{{ $b['label'] }}</td><td>{{ $b['valid'] }}</td><td>{{ $b['rata'] === null ? '–' : number_format($b['rata'], 2, ',', '.') }}</td><td class="font-semibold">{{ S::persen($b['indeks']) }}</td></tr>@endforeach</tbody>
        </table></div>
        </details>
    </section>

    <section class="card p-4 sm:p-5 space-y-4" aria-labelledby="svRekap">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div><h2 id="svRekap" class="font-head font-extrabold text-[18px]">Indeks Kepuasan menurut {{ mb_strtolower(K::REKAP[$menurut]) }}</h2>
                <p class="text-[14px] text-muted">Butir 1–11, skala batang 0–100%.</p></div>
            <div><label for="svMen" class="lbl">Menurut</label><select id="svMen" wire:model.live="menurut" class="field">@foreach (K::REKAP as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></div>
        </div>
        @include('livewire.partials.batang-indeks', ['baris' => $rekap, 'kunci' => 'm'.$menurut])
        <details><summary class="cursor-pointer min-h-[44px] inline-flex items-center font-semibold text-teal-ink">Lihat sebagai tabel</summary>
        <div class="relative overflow-x-auto"><table class="tbl min-w-[680px]">
            <thead><tr><th>{{ K::REKAP[$menurut] }}</th><th>Jawaban</th><th>Indeks Kepuasan</th><th>Valid (1–11)</th><th>Keseluruhan</th><th>Valid (12)</th></tr></thead>
            <tbody>@forelse ($rekap as $r)<tr wire:key="r{{ $menurut }}{{ $loop->index }}"><td>{{ $r['label'] }}</td><td>{{ $r['n'] }}</td><td class="font-semibold">{{ S::persen($r['ik']['indeks']) }}</td><td>{{ $r['ik']['valid'] }}</td><td class="font-semibold">{{ S::persen($r['keseluruhan']['indeks']) }}</td><td>{{ $r['keseluruhan']['valid'] }}</td></tr>@empty<tr><td colspan="6" class="text-muted">Tidak ada jawaban pada saringan ini.</td></tr>@endforelse</tbody>
        </table></div>
        </details>
    </section>

    <section class="card p-4 sm:p-5 space-y-3" aria-labelledby="svJawab">
        <h2 id="svJawab" class="font-head font-extrabold text-[18px]">{{ $jawaban->count() }} jawaban</h2>
        @foreach ($jawaban as $s)
            <details wire:key="s{{ $s->id }}" class="rounded-xl border border-line">
                <summary class="p-4 cursor-pointer min-h-[44px]"><span class="font-semibold">{{ $s->institusi }}</span> · {{ $s->negara }}
                    <span class="block text-[14px] text-muted">{{ S::KATEGORI[$s->kategori][0] }} · {{ $s->namaProdi() }} · {{ Tanggal::indo($s->created_at) }} · IK {{ S::persen(S::indeks(collect([$s]), range(1, 11))['indeks']) }}</span></summary>
                <div class="border-t border-line p-4 space-y-4 text-[15px]">
                    <p>Responden: {{ $s->responden ?? '–' }}, {{ $s->jabatan }} · Email: {{ $s->email ?? '–' }}<br>Periode/tahun mulai: {{ $s->periode }} · Jumlah dinilai: {{ $s->jumlah_dinilai }}</p>
                    <ol class="grid sm:grid-cols-2 gap-x-6 gap-y-1">@foreach (S::BUTIR as $b => $t)<li class="flex justify-between gap-3"><span>{{ $b }}. {{ $t[0] }}</span><b>{{ $s->skor[$b] ?? '–' }}</b></li>@endforeach</ol>
                    <dl class="space-y-2">
                        @foreach (['Keunggulan' => $s->keunggulan, 'Perlu ditingkatkan' => $s->perlu_ditingkatkan, 'Bersedia menerima lagi' => S::BERSEDIA[$s->bersedia][0], 'Saran' => $s->saran] as $lbl => $isi)
                            <div><dt class="font-semibold">{{ $lbl }}</dt><dd class="whitespace-pre-line break-words">{{ $isi ?? '–' }}</dd></div>
                        @endforeach
                    </dl>
                    @if ($kelola)<button type="button" wire:click="hapus({{ $s->id }})" wire:confirm="Hapus jawaban {{ $s->institusi }}? Jawaban tidak bisa dikembalikan." class="underline min-h-[44px]">Hapus jawaban</button>@endif
                </div>
            </details>
        @endforeach
    </section>
    @endif
    @endif
</div>
