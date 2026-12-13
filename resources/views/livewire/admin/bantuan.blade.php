<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Permintaan bantuan</h1>
        <p class="text-body mt-1 max-w-[780px]">Masuk dari halaman publik <a href="{{ route('bantuan') }}" target="_blank" class="underline">/bantuan</a> (mis. tidak bisa masuk, NIM tidak ditemukan). Hubungi pengirim lewat WhatsApp/email, lalu catat tindak lanjutnya di sini.
            @if ($this->petugas()->terbatasJurusan()) Anda melihat permintaan untuk jurusan Anda saja. @endif</p>
    </div>

    @if (session('pesan')) <p class="ok" role="status">{{ session('pesan') }}</p> @endif

    <section class="card p-5 grid sm:grid-cols-[1fr_2fr] gap-3">
        <div><label for="bStatus" class="lbl">Status</label>
            <select id="bStatus" wire:model.live="status" class="field">
                <option value="terbuka">Belum selesai ({{ ($hitung['baru'] ?? 0) + ($hitung['diproses'] ?? 0) }})</option>
                @foreach (\App\Models\PermintaanBantuan::STATUS as $k => $v)<option value="{{ $k }}">{{ $v }} ({{ $hitung[$k] ?? 0 }})</option>@endforeach
                <option value="semua">Semua</option>
            </select></div>
        <div><label for="bCari" class="lbl">Cari nama, NIM, atau nomor BTN-…</label><input id="bCari" wire:model.live.debounce.300ms="cari" class="field"></div>
    </section>

    @if ($terpilih)
        <section class="card p-5 sm:p-6 space-y-4" wire:key="t{{ $terpilih->id }}">
            <div class="flex flex-wrap items-start gap-3">
                <div class="flex-1 min-w-[240px]">
                    <p class="text-[14px] text-muted">{{ $terpilih->kode }} · {{ \App\Support\Tanggal::indo($terpilih->created_at) }} {{ $terpilih->created_at->format('H.i') }}</p>
                    <h2 class="font-head font-bold text-[20px]">{{ $terpilih->nama }} · NIM {{ $terpilih->nim }}</h2>
                    <p class="text-body">{{ $terpilih->labelKategori() }} · {{ $terpilih->prodi?->nama_singkat ?? 'prodi tidak diketahui' }}</p>
                </div>
                <button type="button" wire:click="tutup" class="btn-outline btn-sm">Tutup</button>
            </div>
            <p class="whitespace-pre-line bg-cream rounded-xl px-4 py-3">{{ $terpilih->pesan }}</p>
            <div class="flex flex-wrap gap-2">
                @if ($terpilih->no_wa)<a href="https://wa.me/{{ $terpilih->no_wa }}" target="_blank" rel="noopener" class="btn-primary btn-sm">WhatsApp {{ $terpilih->no_wa }}</a>@endif
                @if ($terpilih->email)<a href="mailto:{{ $terpilih->email }}?subject={{ rawurlencode('Bantuan PANADA '.$terpilih->kode) }}" class="btn-outline btn-sm">Email {{ $terpilih->email }}</a>@endif
                @if ($terpilih->lulusan)<a href="{{ route('admin.lulusan', $terpilih->lulusan) }}" class="btn-outline btn-sm">Buka data lulusan</a>
                @else<span class="pill bg-warn-bg text-warn-ink self-center">NIM tidak ada di data lulusan</span>@endif
            </div>
            @include('partials.riwayat-bantuan', ['p' => $terpilih, 'untukPetugas' => true])
            <form wire:submit="simpan" class="grid sm:grid-cols-[220px_1fr] gap-3 items-start">
                <div><label for="bBaru" class="lbl">Status</label>
                    <select id="bBaru" wire:model.live="statusBaru" class="field">@foreach (\App\Models\PermintaanBantuan::STATUS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label for="bTang" class="lbl">Tambah tindak lanjut <span class="font-normal text-muted">(terlihat oleh pelapor)</span></label>
                    <textarea id="bTang" wire:model="tanggapan" rows="3" maxlength="2000" class="field py-3" placeholder="Contoh: tanggal lahir di data salah, sudah dikoreksi; lulusan sudah bisa masuk."></textarea>
                    @error('tanggapan') <p class="err mt-2">{{ $message }}</p> @enderror</div>
                <div class="sm:col-start-2"><button class="btn-primary">Simpan</button></div>
            </form>
        </section>
    @endif

    <div class="card overflow-x-auto">
        <table class="tbl min-w-[900px]">
            <thead><tr><th>Masuk</th><th>Nomor</th><th>Nama</th><th>NIM</th><th>Masalah</th><th>Prodi</th><th>Status</th><th class="no-sort">Aksi</th></tr></thead>
            <tbody>
                @forelse ($daftar as $p)
                    <tr wire:key="b{{ $p->id }}" @class(['bg-cream' => $dipilih === $p->id])>
                        <td>{{ \App\Support\Tanggal::indo($p->created_at) }}</td>
                        <td class="font-head font-bold">{{ $p->kode }}</td>
                        <td class="font-semibold">{{ $p->nama }}</td>
                        <td>{{ $p->nim }}</td>
                        <td>{{ $p->labelKategori() }}</td>
                        <td>{{ $p->prodi?->nama_singkat ?? '—' }}</td>
                        <td><span @class(['pill', 'bg-lime text-navy' => $p->status === 'baru', 'bg-warn-bg text-warn-ink' => $p->status === 'diproses', 'bg-teal-soft text-teal-ink' => $p->status === 'selesai'])>{{ \App\Models\PermintaanBantuan::STATUS[$p->status] }}</span></td>
                        <td><button type="button" wire:click="pilih({{ $p->id }})" class="btn-outline btn-sm">Tangani</button></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-muted">Tidak ada permintaan bantuan pada pilihan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftar->links() }}
</div>
