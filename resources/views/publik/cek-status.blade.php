@php
    $langkah = [
        ['Menunggu verifikasi', \App\Enums\TahapIjazah::Diimpor],
        ['Diverifikasi jurusan', \App\Enums\TahapIjazah::DisetujuiJurusan],
        ['Tercetak', \App\Enums\TahapIjazah::Tercetak],
        ['Siap diambil', \App\Enums\TahapIjazah::SiapDiambil],
        ['Diterima', \App\Enums\TahapIjazah::Diterima],
    ];
@endphp
<x-layouts::panada title="Cek Status Ijazah">
    <section class="max-w-[920px] mx-auto px-4 sm:px-6 py-10 space-y-5">
        <div class="card p-5 sm:p-8 space-y-5">
            <div>
                <h1 class="h2">Sampai mana ijazahku?</h1>
                <p class="mt-2 text-body">Ketik NIM untuk melihat tahapnya. Tidak ada data pribadi yang ditampilkan.</p>
            </div>
            <form method="GET" action="{{ route('cek-status') }}" class="flex flex-wrap gap-2.5">
                <label for="nim" class="sr-only">NIM</label>
                <input id="nim" name="nim" value="{{ $nim }}" class="field flex-[1_1_220px]" inputmode="numeric" autocomplete="off" placeholder="Contoh: 711490125001" required>
                <button class="btn-navy">Cek Status</button>
            </form>

            <div aria-live="polite">
                @if ($dicari && ! $tahapSaatIni)
                    <p class="err">NIM {{ $nim }} tidak ditemukan. Periksa kembali, atau <a href="{{ route('bantuan', ['masalah' => 'nim']) }}" class="underline">minta bantuan</a> bila namamu ada di SK yudisium.</p>
                @elseif ($tahapSaatIni)
                    <p class="text-[15px] text-body mb-4">NIM <strong>{{ $nim }}</strong> · tahap saat ini: <strong>{{ $tahapSaatIni->label() }}</strong></p>
                    @if ($tertahan)
                        <p class="err mb-4">Proses ijazah sedang tertahan. Hubungi admin jurusan.</p>
                    @endif
                    <ol class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                        @foreach ($langkah as $i => [$label, $min])
                            @php
                                $sudah = $tahapSaatIni->minimal($min);
                                $berikut = $langkah[$i + 1][1] ?? null;
                                $kini = $sudah && (! $berikut || ! $tahapSaatIni->minimal($berikut));
                            @endphp
                            <li class="rounded-xl border px-3 py-3 text-[14px] font-head font-bold {{ $kini ? 'bg-teal text-white border-teal' : ($sudah ? 'bg-teal-soft text-teal-ink border-teal-soft' : 'border-line text-muted') }}" @if ($kini) aria-current="step" @endif>
                                <span class="block text-[12px] font-semibold opacity-80">{{ $i + 1 }}</span>{{ $label }}
                            </li>
                        @endforeach
                    </ol>
                    @if ($tahapSumprof)
                        <h2 class="font-head font-bold text-[18px] mt-6 mb-2">Naskah sumpah profesi · {{ $tahapSumprof->label() }}</h2>
                        <x-tahap-sumprof :tahap="$tahapSumprof" />
                    @endif
                @endif
            </div>
        </div>
    </section>
</x-layouts::panada>
