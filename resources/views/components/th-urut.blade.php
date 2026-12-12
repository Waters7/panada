@props(['kolom', 'urut' => '', 'arah' => 'asc'])
@php $aktif = $urut === $kolom; @endphp
<th aria-sort="{{ $aktif ? ($arah === 'desc' ? 'descending' : 'ascending') : 'none' }}" {{ $attributes }}>
    <button type="button" wire:click="urutkan('{{ $kolom }}')" class="inline-flex items-center gap-1 min-h-[44px] font-head font-bold text-left hover:text-ink {{ $aktif ? 'text-ink' : '' }}">
        {{ $slot }}<span aria-hidden="true" class="text-[11px] {{ $aktif ? '' : 'opacity-40' }}">{{ $aktif ? ($arah === 'desc' ? '▼' : '▲') : '▲▼' }}</span>
    </button>
</th>
