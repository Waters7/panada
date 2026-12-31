@php use App\Support\PilihanTracer; @endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <a href="{{ route('admin.tracer') }}" wire:navigate class="inline-flex items-center min-h-[44px] text-[14px] font-semibold text-teal-ink hover:underline">Kembali ke Tracer Study</a>
        <h1 class="h2">Kiriman tracer tanpa login</h1>
        <p class="text-body mt-1 max-w-[820px]">Jawaban lulusan {{ $tahun }} yang dikirim lewat tautan. Datanya terpisah dari isian petugas dan tidak masuk rekap.</p>
    </div>

    @if (session('pesan'))<p class="ok" role="status">✓ {{ session('pesan') }}</p>@endif

    <section class="card p-5 flex flex-wrap items-center gap-5" aria-labelledby="tmTautan">
            <img src="{{ $qr }}" alt="QR halaman isian tracer" class="w-[120px] h-[120px] bg-white rounded-lg p-1">
            <div class="flex-[1_1_300px] min-w-0 space-y-2" x-data="{ disalin: false }">
                <h2 id="tmTautan" class="font-head font-extrabold text-[18px]">Isian tanpa login <span @class(['pill ml-1', 'bg-teal-soft text-teal-ink' => $dibuka, 'bg-warn-bg text-warn-ink' => ! $dibuka])>{{ $dibuka ? 'Dibuka' : 'Ditutup' }}</span></h2>
                <p class="text-body break-all">{{ $tautan }}</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn-outline min-h-[44px]" x-on:click="navigator.clipboard.writeText(@js($tautan)).then(() => { disalin = true; setTimeout(() => disalin = false, 2000) })"><span x-text="disalin ? 'Tersalin' : 'Salin tautan'">Salin tautan</span></button>
                    <a href="{{ $qr }}" download="qr-isi-tracer-{{ $tahun }}" class="btn-outline min-h-[44px]">Unduh QR</a>
                    <a href="{{ $tautan }}" target="_blank" rel="noopener" class="btn-outline min-h-[44px]">Buka halaman</a>
                    <button type="button" wire:click="ubahStatus" class="btn-outline min-h-[44px]" @if ($dibuka) wire:confirm="Tutup isian tanpa login? Alumni tidak bisa mengirim jawaban sampai dibuka lagi." @endif>{{ $dibuka ? 'Tutup isian' : 'Buka isian' }}</button>
                </div>
                <p class="text-[14px] text-muted">Siapa pun yang memegang tautan bisa mengirim jawaban. Periksa kirimannya sebelum mengunduh templat.</p>
            </div>
        </section>

    <section class="card p-5 space-y-4" aria-labelledby="tkDaftar">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-[1_1_300px]">
                <h2 id="tkDaftar" class="font-head font-extrabold text-[18px]">{{ $jumlahSemua }} kiriman dari {{ $jumlahOrang }} NIM</h2>
                <p class="text-[14px] text-muted">Bila satu NIM mengirim lebih dari sekali, unduhan memakai kiriman terbaru. Hapus kiriman yang salah supaya kiriman sebelumnya yang dipakai.</p>
            </div>
            @if ($jumlahDipakai)
                <button type="button" wire:click="unduh" wire:loading.attr="disabled" wire:target="unduh" class="btn-primary min-h-[44px]"><span wire:loading.remove wire:target="unduh">Unduh templat terisi ({{ $jumlahDipakai }})</span><span wire:loading wire:target="unduh">Menyiapkan…</span></button>
            @endif
        </div>
        @error('unduh')<p class="err" role="alert">{{ $message }}</p>@enderror
        @if (! $jumlahSemua)
            <p class="text-muted">Belum ada kiriman. Bagikan tautan atau QR di atas kepada alumni.</p>
        @else
            <div class="grid sm:grid-cols-2 gap-3">
                <div><label for="tkCari" class="lbl text-[13px]">Cari nama atau NIM</label><input id="tkCari" wire:model.live.debounce.300ms="cari" class="field min-h-[44px]"></div>
                <div><label for="tkTampil" class="lbl text-[13px]">Tampilkan</label><select id="tkTampil" wire:model.live="tampil" class="field min-h-[44px]"><option value="">Semua kiriman</option><option value="dipakai">Yang dipakai di unduhan</option><option value="duplikat">NIM yang mengirim lebih dari sekali</option></select></div>
            </div>
            <div class="relative overflow-x-auto">
                <table class="tbl min-w-[900px]">
                    <thead><tr><th>Nama</th><th>Program studi</th><th>Jawaban</th><th>Dikirim</th><th>Status</th><th class="no-sort">Tindakan</th></tr></thead>
                    <tbody>
                        @forelse ($daftar as $b)
                            @php $k = $b['k']; @endphp
                            <tr wire:key="k{{ $k->id }}">
                                <td><span class="font-semibold">{{ $k->nama }}</span><br><span class="text-[13px] text-muted">{{ $k->nim }}</span></td>
                                <td>{{ PilihanTracer::PRODI[$k->kode_prodi] ?? $k->kode_prodi }}</td>
                                <td>{{ $k->bekerja ? $k->jabatan.', '.$k->instansi : 'Tidak bekerja: '.$k->alasan_tidak_bekerja }}@if ($k->lanjut_studi)<br><span class="text-[13px] text-muted">Melanjutkan studi</span>@endif</td>
                                <td class="whitespace-nowrap">{{ $k->created_at->format('d/m/Y H.i') }}</td>
                                <td>
                                    <span @class(['pill', 'bg-teal-soft text-teal-ink' => $b['status'] === 'dipakai', 'bg-cream text-muted' => $b['status'] !== 'dipakai'])>{{ ['dipakai' => 'Dipakai', 'lama' => 'Kiriman lama', 'portal' => 'Sudah di SI-Poltekkes', 'petugas' => 'Sudah diisi petugas'][$b['status']] }}</span>
                                    @if ($b['jumlah'] > 1)<br><span class="pill bg-warn-bg text-warn-ink mt-1">Duplikat, {{ $b['jumlah'] }} kiriman</span>@endif
                                </td>
                                <td><button type="button" wire:click="hapus({{ $k->id }})" wire:confirm="Hapus kiriman {{ $k->nama }} tanggal {{ $k->created_at->format('d/m/Y H.i') }}? Tidak bisa dikembalikan." class="btn-outline min-h-[44px]">Hapus<span class="sr-only"> kiriman {{ $k->nama }}</span></button></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">Tidak ada kiriman pada pilihan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
