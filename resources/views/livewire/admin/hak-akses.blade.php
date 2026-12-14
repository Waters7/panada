<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 space-y-5">
    <div>
        <h1 class="h2">Hak akses &amp; peran</h1>
        <p class="text-body mt-1 max-w-[820px]">Centang hak akses untuk setiap peran, lalu tekan <b>Simpan hak akses</b>. Peran ditetapkan ke akun petugas di menu <a href="{{ route('admin.pengguna') }}" wire:navigate class="underline font-semibold">Pengguna</a>. Super admin selalu memiliki semua hak. Setiap perubahan tercatat di log aktivitas.</p>
    </div>

    @if ($pesan) <p class="ok" role="status">{{ $pesan }}</p> @endif

    <form wire:submit="simpan" class="card overflow-x-auto">
        <table class="tbl min-w-[860px]">
            <thead>
                <tr>
                    <th class="min-w-[260px]">Hak akses</th>
                    @foreach ($peran as $r)
                        <th class="text-center align-bottom min-w-[110px]" scope="col">
                            <span class="block">{{ $r['label'] }}</span>
                            <span class="block text-[12px] font-normal text-muted">{{ $r['akun'] }} akun</span>
                            @unless ($r['sistem'])
                                <button type="button" wire:click="hapusPeran(@js($r['nama']))" wire:confirm="Hapus peran {{ $r['label'] }}?" class="text-[12px] underline text-warn-ink min-h-[32px]">Hapus</button>
                            @endunless
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($daftar as $grup => $isi)
                    <tr><th colspan="{{ $peran->count() + 1 }}" class="bg-cream text-[13px] uppercase tracking-wide">{{ $grup }}</th></tr>
                    @foreach ($isi as $hak => [$label, $ket])
                        <tr wire:key="h-{{ $hak }}">
                            <td><span class="font-semibold">{{ $label }}</span><div class="text-[13px] text-muted">{{ $ket }}</div></td>
                            @foreach ($peran as $r)
                                <td class="text-center">
                                    @if ($r['nama'] === 'super_admin')
                                        <input type="checkbox" checked disabled class="w-5 h-5 accent-teal" aria-label="{{ $label }} untuk {{ $r['label'] }} (selalu)">
                                    @else
                                        <input type="checkbox" wire:model="matriks.{{ $r['id'] }}.{{ \App\Livewire\Admin\HakAkses::kunci($hak) }}" class="w-5 h-5 accent-teal" aria-label="{{ $label }} untuk {{ $r['label'] }}">
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
        <div class="p-4 border-t border-line flex flex-wrap gap-3 items-center">
            <button class="btn-primary" wire:loading.attr="disabled" wire:target="simpan">Simpan hak akses</button>
            <p class="text-[14px] text-muted">Tanpa hak <b>Semua jurusan</b>, akun hanya melihat lulusan jurusan yang dipilih di menu Pengguna.</p>
        </div>
    </form>

    <form wire:submit="tambahPeran" class="card p-5 grid sm:grid-cols-[1fr_1fr_auto] gap-3 items-end">
        <h2 class="sm:col-span-3 font-head font-bold text-[18px]">Tambah peran</h2>
        <div>
            <label for="peranBaru" class="lbl">Nama peran</label>
            <input id="peranBaru" wire:model="peranBaru" class="field" maxlength="60" placeholder="Contoh: Operator Prodi">
            @error('peranBaru') <p class="err mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="salinDari" class="lbl">Salin hak akses dari (opsional)</label>
            <select id="salinDari" wire:model="salinDari" class="field">
                <option value="">— Mulai kosong —</option>
                @foreach ($peran as $r) <option value="{{ $r['nama'] }}">{{ $r['label'] }}</option> @endforeach
            </select>
        </div>
        <button class="btn-outline min-h-[48px]">Tambah peran</button>
    </form>
</div>
