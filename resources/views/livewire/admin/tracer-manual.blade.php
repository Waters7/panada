@php
    use App\Support\PilihanTracer;
    $perluKirim = $daftar->reject(fn ($m) => $portal->has('n'.$m->nim))->count();
@endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <a href="{{ route('admin.tracer') }}" wire:navigate class="inline-flex items-center min-h-[44px] text-[14px] font-semibold text-teal-ink hover:underline">Kembali ke Tracer Study</a>
        <h1 class="h2">Isi tracer manual lulusan {{ $tahun }}</h1>
        <p class="text-body mt-1 max-w-[820px]">Untuk alumni yang belum mengisi di SI-Poltekkes. Isi hanya jawaban yang benar-benar diterima dari alumni, jangan menebak.</p>
    </div>

    <div class="max-w-[260px]">
        <label for="tmTahun" class="lbl">Tahun lulus</label>
        <select id="tmTahun" wire:model.live="tahun" class="field">@foreach ($semuaTahun as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select>
    </div>

    @if (session('pesan'))<p class="ok" role="status">✓ {{ session('pesan') }}</p>@endif

    <form wire:submit="simpan" id="tmForm" class="card p-5 sm:p-6 space-y-6 scroll-mt-24">
            <h2 class="font-head font-extrabold text-[20px]">{{ $ubahId ? 'Ubah isian' : 'Isian baru' }}</h2>
            @include('livewire.partials.form-tracer', ['ket' => $terkunci ? 'Nama, program studi, dan tahun lulus diambil dari data lulusan PANADA.' : 'NIM dan program studi harus sama dengan PD-DIKTI. Setelah NIM diketik, PANADA memeriksa apakah alumni ini sudah mengisi sendiri.'])

            <div class="flex flex-wrap gap-3">
                <button class="btn-primary" wire:loading.attr="disabled" wire:target="simpan">Simpan jawaban</button>
                <button type="button" wire:click="batal" class="btn-outline">{{ $ubahId ? 'Batal mengubah' : 'Kosongkan' }}</button>
            </div>
    </form>

    <section class="card p-5 space-y-4" aria-labelledby="tmDaftar">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-[1_1_300px]">
                <h2 id="tmDaftar" class="font-head font-extrabold text-[18px]">Sudah diisikan: {{ $daftar->count() }} alumni lulusan {{ $tahun }}</h2>
                <p class="text-[14px] text-muted">Unduhan memakai templat resmi SI-Poltekkes. Sebelum dikirim, lengkapi nomor WhatsApp petugas di lembar "Mulai di Sini".</p>
            </div>
            @if ($perluKirim)
                <button type="button" wire:click="unduh" wire:loading.attr="disabled" wire:target="unduh" class="btn-primary min-h-[44px]"><span wire:loading.remove wire:target="unduh">Unduh templat terisi ({{ $perluKirim }})</span><span wire:loading wire:target="unduh">Menyiapkan…</span></button>
            @endif
        </div>
        @error('unduh')<p class="err" role="alert">{{ $message }}</p>@enderror
        @if ($daftar->isEmpty())
            <p class="text-muted">Belum ada isian manual untuk lulusan {{ $tahun }}.</p>
        @else
            <div class="relative overflow-x-auto">
                <table class="tbl min-w-[860px]">
                    <thead><tr><th>Nama</th><th>Program studi</th><th>Jawaban</th><th>Diisi oleh</th><th class="no-sort">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach ($daftar as $m)
                            <tr wire:key="m{{ $m->id }}">
                                <td><span class="font-semibold">{{ $m->nama }}</span><br><span class="text-[13px] text-muted">{{ $m->nim }}</span>
                                    @if ($portal->has('n'.$m->nim))<br><span class="pill bg-teal-soft text-teal-ink">Sudah mengisi sendiri, tidak ikut diunduh</span>@endif</td>
                                <td>{{ PilihanTracer::PRODI[$m->kode_prodi] ?? $m->kode_prodi }}</td>
                                <td>{{ $m->bekerja ? $m->jabatan.', '.$m->instansi : 'Tidak bekerja: '.$m->alasan_tidak_bekerja }}@if ($m->lanjut_studi)<br><span class="text-[13px] text-muted">Melanjutkan studi</span>@endif</td>
                                <td>{{ $m->petugas?->name ?? '–' }}<br><span class="text-[13px] text-muted">{{ $m->updated_at->format('d/m/Y H.i') }}</span></td>
                                <td class="whitespace-nowrap">
                                    <button type="button" wire:click="ubah({{ $m->id }})" x-on:click="document.getElementById('tmForm').scrollIntoView()" class="btn-outline min-h-[44px]">Ubah<span class="sr-only"> {{ $m->nama }}</span></button>
                                    <button type="button" wire:click="hapus({{ $m->id }})" wire:confirm="Hapus isian manual {{ $m->nama }}?" class="btn-outline min-h-[44px]">Hapus<span class="sr-only"> {{ $m->nama }}</span></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
