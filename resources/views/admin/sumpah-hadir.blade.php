<x-layouts::panada title="Kehadiran Sumpah" :petugas="true">
<div class="max-w-[560px] mx-auto px-4 py-10">
    <div class="card p-6 space-y-2 text-center">
        <p class="pill {{ $sudah ? 'bg-warn-bg text-warn-ink' : 'bg-teal-soft text-teal-ink' }}">{{ $sudah ? 'Sudah tercatat hadir '.$p->hadir_at->format('H.i') : 'Hadir dicatat '.$p->hadir_at->format('H.i') }}</p>
        <h1 class="font-serif font-bold text-[28px]">{{ $p->lulusan->nama }}</h1>
        <p class="text-body">{{ $p->lulusan->nim }} · {{ $p->lulusan->prodi->nama_singkat }} · Agama {{ $p->lulusan->agama ?: '–' }}</p>
        <p class="text-muted">{{ $p->acara->nama }}</p>
        <a href="{{ route('admin.sumpah', ['acara' => $p->sumpah_acara_id]) }}" class="btn-outline mt-3">Daftar peserta</a>
    </div>
</div>
</x-layouts::panada>
