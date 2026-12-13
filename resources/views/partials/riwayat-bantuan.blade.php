{{-- Riwayat tindak lanjut permintaan bantuan. $p: PermintaanBantuan; $untukPetugas: tampilkan nama petugas. --}}
@php $riwayat = $p->tindakLanjut; @endphp
<div class="space-y-2">
    <p class="font-head font-bold text-[15px]">Tindak lanjut</p>
    @forelse ($riwayat as $t)
        <div class="rounded-xl border border-line px-4 py-3" wire:key="tl{{ $t->id }}">
            <p class="text-[13px] text-muted">
                {{ \App\Support\Tanggal::indo($t->created_at) }}, {{ $t->created_at->timezone(config('app.timezone'))->format('H.i') }}
                · <span class="pill {{ $t->status === 'selesai' ? 'bg-teal-soft text-teal-ink' : 'bg-warn-bg text-warn-ink' }}">{{ \App\Models\PermintaanBantuan::STATUS[$t->status] ?? $t->status }}</span>
                @if (! empty($untukPetugas) && $t->petugas) · {{ $t->petugas->name }} @endif
            </p>
            @if ($t->catatan)<p class="mt-1 whitespace-pre-line">{{ $t->catatan }}</p>@else<p class="mt-1 text-muted">Status diperbarui.</p>@endif
        </div>
    @empty
        <p class="text-muted text-[15px]">Belum ada tindak lanjut. Permintaan sudah diterima dan menunggu ditangani petugas.</p>
    @endforelse
</div>
