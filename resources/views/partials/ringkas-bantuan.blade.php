{{-- Ringkasan satu permintaan bantuan untuk pelapor. --}}
<div class="flex flex-wrap items-start gap-x-3 gap-y-1">
    <p class="font-head font-bold text-[17px] tracking-wide">{{ $p->kode }}</p>
    <span class="pill {{ $p->status === 'selesai' ? 'bg-teal-soft text-teal-ink' : 'bg-warn-bg text-warn-ink' }}">{{ \App\Models\PermintaanBantuan::STATUS[$p->status] ?? $p->status }}</span>
    <p class="w-full text-[14px] text-muted">{{ $p->labelKategori() }} · dikirim {{ \App\Support\Tanggal::indo($p->created_at) }}</p>
</div>
@empty($tanpaPesan)
<p class="whitespace-pre-line bg-cream rounded-xl px-4 py-3 text-[15px]">{{ $p->pesan }}</p>
@endempty
