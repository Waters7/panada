@php use App\Models\SurveiMitra as S;
    $t = fn (string $k) => __('survei.'.$k);
    $negara = array_map(fn ($id, $lain) => [$id, ...$lain][$i], array_keys(S::NEGARA), S::NEGARA); @endphp
<x-layouts::panada :title="$t('judul_pendek')">
<section lang="{{ $bahasa }}" class="max-w-[860px] mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
    <header class="space-y-3">
        <nav aria-label="Bahasa / Language / 言語" class="flex flex-wrap gap-2">
            @foreach (S::BAHASA as $kode => [, $nama])
                <a href="{{ route('survei-mitra', array_filter(['bahasa' => $kode, 'kategori' => request('kategori')])) }}" lang="{{ $kode }}" hreflang="{{ $kode }}" data-bahasa @if ($kode === $bahasa) aria-current="true" @endif
                    @class(['inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl border font-head font-bold', 'bg-teal text-white border-teal' => $kode === $bahasa, 'border-line hover:bg-cream' => $kode !== $bahasa])>{{ $nama }}</a>
            @endforeach
        </nav>
        <p class="font-head font-bold text-teal-ink">Poltekkes Kemenkes Manado</p>
        <h1 class="h2">{{ $t('judul') }}</h1>
    </header>

    @if ($terkirim)
        @php $lain = $terkirim === 'magang' ? 'lulusan' : 'magang'; @endphp
        <div class="card p-6 sm:p-8 space-y-3" role="status">
            <h2 class="font-head font-extrabold text-[22px]">{{ $t('terima_kasih') }}</h2>
            <p class="text-body">{{ $t('diterima.'.$lain) }}</p>
            <p class="pt-2"><a href="{{ route('survei-mitra', ['bahasa' => $bahasa, 'kategori' => $lain]) }}" class="btn-outline">{{ $t('isi_lagi') }}</a></p>
        </div>
    @elseif (! $dibuka && ! $pratinjau && ! $errors->has('tutup'))
        <div class="card p-6 sm:p-8 space-y-2">
            <h2 class="font-head font-extrabold text-[20px]">{{ $t('tutup_judul') }}</h2>
            <p class="text-body">{{ $t('tutup_isi') }}</p>
        </div>
    @else
        @if ($pratinjau)<p class="card p-4 bg-warn-bg text-warn-ink">Pratinjau petugas: survei masih ditutup. Instansi belum bisa melihat atau mengirim formulir ini.</p>@endif

        <div class="card p-5 sm:p-6 space-y-3 text-body">
            <p>{{ $t('sapaan') }}</p>
            <p>{{ $t('pengantar') }}</p>
        </div>

        <form method="POST" action="{{ route('survei-mitra.kirim') }}" class="space-y-6" novalidate x-data="{ kirim: false }" x-init="setTimeout(() => $root.querySelector('[id$=-err]')?.scrollIntoView({ block: 'center' }), 300)" x-on:submit="kirim = true">
            @csrf
            <input type="hidden" name="kunci" value="{{ $kunci }}">
            <input type="hidden" name="bahasa" value="{{ $bahasa }}">
            <div class="hidden" aria-hidden="true"><label for="situs">Jangan diisi</label><input id="situs" name="situs" tabindex="-1" autocomplete="off"></div>
            @if ($errors->any())
                <p class="err" role="alert">{{ $errors->first('tutup') ?: $t('galat.periksa') }}</p>
            @endif

            <section class="card p-5 sm:p-8 space-y-5" aria-labelledby="bagA">
                <h2 id="bagA" class="font-head font-extrabold text-[20px]">{{ $t('bag_a') }}</h2>

                <fieldset @error('kategori') aria-describedby="kategori-err" @enderror>
                    <legend class="lbl">{{ $t('kategori') }}</legend>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach (S::KATEGORI as $k => $teks)
                            <label class="flex items-center gap-3 rounded-xl border border-line p-3 min-h-[52px] cursor-pointer has-[:checked]:border-teal has-[:checked]:bg-teal-soft">
                                <input type="radio" name="kategori" value="{{ $k }}" @checked(old('kategori', request('kategori')) === $k) class="w-5 h-5 accent-teal shrink-0" required>
                                <span class="font-semibold">{{ $teks[$i] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('kategori') <p id="kategori-err" class="err mt-2">{{ $message }}</p> @enderror
                    <p class="text-[14px] text-muted mt-2">{{ $t('kategori_ket') }}</p>
                </fieldset>

                <div class="grid sm:grid-cols-2 gap-4">
                    @foreach ([
                        ['institusi', true, ['autocomplete' => 'organization', 'maxlength' => 150]],
                        ['negara', true, ['list' => 'daftarNegara', 'autocomplete' => 'country-name', 'maxlength' => 80]],
                        ['responden', false, ['autocomplete' => 'name', 'maxlength' => 150]],
                        ['jabatan', true, ['autocomplete' => 'organization-title', 'maxlength' => 120]],
                        ['email', false, ['type' => 'email', 'autocomplete' => 'email', 'maxlength' => 150]],
                        ['prodi', true, []],
                        ['periode', true, ['maxlength' => 100, 'placeholder' => $t('periode_contoh')]],
                        ['jumlah_dinilai', true, ['type' => 'number', 'inputmode' => 'numeric', 'min' => 1, 'max' => 9999]],
                    ] as [$n, $wajib, $atr])
                        @php $a = (new \Illuminate\View\ComponentAttributeBag($atr))->merge(['id' => $n, 'name' => $n, 'class' => 'field', 'required' => $wajib, 'aria-invalid' => $errors->has($n) ? 'true' : null, 'aria-describedby' => $errors->has($n) ? $n.'-err' : null]); @endphp
                        <div class="flex flex-col">
                            <label for="{{ $n }}" class="lbl">{{ $t('isian.'.$n) }} @unless ($wajib)<span class="font-normal text-muted">{{ $t('opsional') }}</span>@endunless</label>
                            <div class="mt-auto">
                                @if ($n === 'prodi')
                                    <select {{ $a }}>
                                        <option value="">{{ $t('pilih') }}</option>
                                        @foreach ($semuaProdi as $p)<option value="{{ $p->id }}" @selected((string) old('prodi') === (string) $p->id)>{{ $i && isset(S::PRODI[$p->nama_singkat]) ? S::PRODI[$p->nama_singkat][$i - 1] : $p->nama_singkat }}</option>@endforeach
                                        <option value="beberapa" @selected(old('prodi') === 'beberapa')>{{ $t('beberapa_prodi') }}</option>
                                    </select>
                                @else
                                    <input {{ $a }} value="{{ old($n) }}">
                                @endif
                            </div>
                            @error($n) <p id="{{ $n }}-err" class="err mt-2">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <datalist id="daftarNegara">@foreach ($negara as $x)<option value="{{ $x }}">@endforeach</datalist>
                </div>
            </section>

            <section class="card p-5 sm:p-8 space-y-5" aria-labelledby="bagB">
                <div class="space-y-2">
                    <h2 id="bagB" class="font-head font-extrabold text-[20px]">{{ $t('bag_b') }}</h2>
                    <p class="text-body">{{ $t('petunjuk_skor') }}</p>
                    <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-1 text-[15px] rounded-xl bg-cream p-4">
                        @foreach (S::SKALA as $s => $teks)<div class="flex gap-2"><dt class="font-bold w-9 shrink-0">{{ $s }}</dt><dd>{{ $teks[$i] }}</dd></div>@endforeach
                        <div class="flex gap-2"><dt class="font-bold w-9 shrink-0">N/A</dt><dd>{{ $t('na') }}</dd></div>
                    </dl>
                </div>
                @foreach (S::BUTIR as $b => $teks)
                    <fieldset class="border-t border-line pt-4" @error("skor.$b") aria-describedby="skor{{ $b }}-err" @enderror>
                        <legend class="float-left w-full mb-3"><span class="font-semibold">{{ $b }}. {{ $teks[$i] }}</span></legend>
                        <div class="clear-both grid grid-cols-6 gap-1 sm:gap-2.5">
                            @foreach ([5, 4, 3, 2, 1, 'na'] as $s)
                                <label class="relative flex items-center justify-center min-h-[48px] rounded-xl border border-line bg-field font-head font-bold cursor-pointer has-[:checked]:bg-teal has-[:checked]:text-white has-[:checked]:border-teal has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal has-[:focus-visible]:ring-offset-2">
                                    <input type="radio" name="skor[{{ $b }}]" value="{{ $s }}" @checked((string) old("skor.$b") === (string) $s) class="sr-only" required
                                        aria-label="{{ $s === 'na' ? 'N/A, '.$t('na') : $s.', '.S::SKALA[$s][$i] }}">
                                    <span aria-hidden="true">{{ $s === 'na' ? 'N/A' : $s }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error("skor.$b") <p id="skor{{ $b }}-err" class="err mt-2">{{ $message }}</p> @enderror
                    </fieldset>
                @endforeach
            </section>

            <section class="card p-5 sm:p-8 space-y-5" aria-labelledby="bagC">
                <h2 id="bagC" class="font-head font-extrabold text-[20px]">{{ $t('bag_c') }}</h2>
                @foreach (['keunggulan', 'perlu_ditingkatkan', 'bersedia', 'saran'] as $n)
                    @if ($n === 'bersedia')
                        <fieldset @error($n) aria-describedby="{{ $n }}-err" @enderror>
                            <legend class="lbl">{{ $t('tanya.'.$n) }}</legend>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach (S::BERSEDIA as $k => $teks)
                                    <label class="flex flex-col sm:flex-row items-center justify-center gap-x-2 gap-y-1 rounded-xl border border-line p-2 min-h-[52px] text-center cursor-pointer has-[:checked]:border-teal has-[:checked]:bg-teal-soft">
                                        <input type="radio" name="bersedia" value="{{ $k }}" @checked(old('bersedia') === $k) class="w-5 h-5 accent-teal shrink-0" required>
                                        <span class="font-semibold">{{ $teks[$i] }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error($n) <p id="{{ $n }}-err" class="err mt-2">{{ $message }}</p> @enderror
                        </fieldset>
                    @else
                        <div>
                            <label for="{{ $n }}" class="lbl">{{ $t('tanya.'.$n) }}</label>
                            <textarea id="{{ $n }}" name="{{ $n }}" rows="4" maxlength="3000" class="field" @error($n) aria-invalid="true" aria-describedby="{{ $n }}-err" @enderror>{{ old($n) }}</textarea>
                            @error($n) <p id="{{ $n }}-err" class="err mt-2">{{ $message }}</p> @enderror
                        </div>
                    @endif
                @endforeach
            </section>

            <button class="btn-primary w-full sm:w-auto min-h-[52px]" @disabled($pratinjau) x-bind:disabled="kirim || {{ $pratinjau ? 'true' : 'false' }}">{{ $t('kirim') }}</button>
        </form>
        <script>
            // Ganti bahasa di tengah pengisian: simpan isian sementara di tab ini, lalu pulihkan.
            (() => {
                const f = document.querySelector('form[action$="/survei-mitra"]'), kunci = 'survei-mitra-isian', lewati = ['_token', 'bahasa', 'situs'];
                document.querySelectorAll('a[data-bahasa]').forEach((a) => a.addEventListener('click', () => sessionStorage.setItem(kunci, JSON.stringify([...new FormData(f)].filter(([n]) => ! lewati.includes(n))))));
                const isi = sessionStorage.getItem(kunci);
                sessionStorage.removeItem(kunci);
                for (const [n, v] of JSON.parse(isi ?? '[]')) {
                    const e = f.elements[n];
                    if (e) e.value = v;
                }
            })();
        </script>
    @endif
</section>
</x-layouts::panada>
