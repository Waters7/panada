{{-- Pemilih jenis masuk: lulusan (NIM + tanggal lahir) atau petugas (NIP/email + kata sandi). --}}
@php($aktif = $aktif ?? 'lulusan')
<nav aria-label="Jenis akun" class="grid grid-cols-2 gap-1 p-1 rounded-2xl bg-cream border border-line">
    @foreach (['lulusan' => ['Lulusan', 'NIM', route('lulusan.masuk')], 'petugas' => ['Petugas', 'NIP/email', route('login')]] as $k => [$label, $kunci, $url])
        <a href="{{ $url }}" @if ($aktif === $k) aria-current="page" @endif
           class="min-h-[48px] rounded-xl flex flex-col items-center justify-center leading-tight font-semibold text-[15px] {{ $aktif === $k ? 'bg-card text-ink shadow-sm' : 'text-muted hover:text-ink' }}">
            {{ $label }}<span class="text-[12px] font-normal">masuk dengan {{ $kunci }}</span>
        </a>
    @endforeach
</nav>
