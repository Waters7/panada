<section class="max-w-[860px] mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
    <header class="space-y-2">
        <h1 class="h2">Tracer study lulusan {{ $tahun }}</h1>
        <p class="text-body">Poltekkes Kemenkes Manado ingin tahu kegiatan Anda setelah lulus. Mengisi hanya beberapa menit, tanpa perlu masuk akun.</p>
    </header>

    @if ($terkirim)
        <div class="card p-6 sm:p-8 space-y-3" role="status">
            <h2 class="font-head font-extrabold text-[22px]">Terima kasih, jawaban sudah kami terima</h2>
            <p class="text-body">Bila ada yang perlu diperbaiki, hubungi bagian akademik.</p>
            <button type="button" wire:click="isiLagi" class="btn-outline">Isi untuk alumni lain</button>
        </div>
    @elseif (! $dibuka)
        <div class="card p-6 sm:p-8 space-y-2" role="status">
            <h2 class="font-head font-extrabold text-[20px]">Pengisian sudah ditutup</h2>
            <p class="text-body">Untuk pertanyaan tentang tracer study, hubungi bagian akademik lewat halaman <a href="{{ route('bantuan') }}" class="underline font-semibold">Bantuan</a>.</p>
        </div>
    @else
        <form wire:submit="kirim" class="card p-5 sm:p-8 space-y-6" novalidate>
            <div class="hidden" aria-hidden="true"><label for="situs">Jangan diisi</label><input id="situs" wire:model="situs" tabindex="-1" autocomplete="off"></div>
            @include('livewire.partials.form-tracer', ['terkunci' => false, 'periksaNim' => false, 'ket' => 'Tulis NIM dan nama sesuai ijazah.'])

            <div class="border-t border-line pt-5 space-y-3">
                <p class="text-[14px] text-muted">Data ini hanya dilihat petugas tracer Poltekkes Kemenkes Manado dan dikirim ke SI-Poltekkes, Kementerian Kesehatan.</p>
                <label class="opt"><input type="checkbox" wire:model="benar" class="w-5 h-5 accent-teal shrink-0">Jawaban ini benar dan berasal dari alumni yang namanya tertulis di atas.</label>
                @error('benar')<p class="err">{{ $message }}</p>@enderror
            </div>
            @if ($errors->any())<p class="err" role="alert">{{ $errors->first('kirim') ?: 'Ada isian yang perlu diperbaiki. Periksa kolom yang diberi keterangan di atas.' }}</p>@endif
            <button class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled" wire:target="kirim"><span wire:loading.remove wire:target="kirim">Kirim jawaban</span><span wire:loading wire:target="kirim">Mengirim…</span></button>
        </form>
    @endif
</section>
