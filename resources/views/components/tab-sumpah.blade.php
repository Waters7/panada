@props(['aktif'])
<nav class="flex flex-wrap gap-2" aria-label="Sub menu sumpah profesi">
    @foreach ([['admin.sumpah', 'Alumni & cetak naskah'], ['admin.sumpah.pengaturan', 'Pengaturan format'], ['admin.sumpah.acara', 'Acara & kehadiran']] as [$rute, $label])
        <a href="{{ route($rute) }}" wire:navigate @if ($aktif === $rute) aria-current="page" @endif
           class="min-h-[44px] inline-flex items-center px-4 rounded-full border font-head font-bold text-[14px] no-underline {{ $aktif === $rute ? 'bg-teal border-teal text-white' : 'border-line text-ink' }}">{{ $label }}</a>
    @endforeach
</nav>
