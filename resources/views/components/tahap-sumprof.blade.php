@props(['tahap'])
{{-- Langkah naskah sumpah/janji profesi: Pembuatan → Penandatanganan → Cetak → Dapat diambil --}}
<ol class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
    @foreach (\App\Enums\TahapSumprof::cases() as $i => $t)
        @php($kini = $t === $tahap)
        @php($sudah = $t->value <= $tahap->value)
        <li class="rounded-xl border px-3 py-3 text-[14px] font-head font-bold {{ $kini ? 'bg-teal text-white border-teal' : ($sudah ? 'bg-teal-soft text-teal-ink border-teal-soft' : 'border-line text-muted') }}" @if ($kini) aria-current="step" @endif>
            <span class="block text-[12px] font-semibold opacity-80">{{ $i + 1 }}</span>{{ $t->label() }}
        </li>
    @endforeach
</ol>
