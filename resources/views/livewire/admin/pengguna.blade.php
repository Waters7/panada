<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 space-y-5">
    <h1 class="h2">Akun petugas</h1>
    @if (session('pesan'))<p class="ok" role="status">{{ session('pesan') }}</p>@endif

    <form wire:submit="simpan" class="card p-5 grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <div class="sm:col-span-2 lg:col-span-3">
            <h2 class="font-head font-bold text-[18px]">{{ $ubahId ? 'Ubah akun' : 'Akun baru' }}</h2>
            @unless ($ubahId)<p class="text-[14px] text-muted">Petugas masuk dengan NIP atau email. Kata sandi awal = NIP dan wajib diganti saat pertama masuk.</p>@endunless
        </div>
        <div><label class="lbl" for="uNama">Nama</label><input id="uNama" wire:model="f.name" class="field">@error('f.name')<p class="err mt-1">{{ $message }}</p>@enderror</div>
        <div><label class="lbl" for="uNip">NIP</label><input id="uNip" wire:model="f.nip" class="field" inputmode="numeric" maxlength="21">@error('f.nip')<p class="err mt-1">{{ $message }}</p>@enderror</div>
        <div><label class="lbl" for="uEmail">Email (opsional)</label><input id="uEmail" type="email" wire:model="f.email" class="field">@error('f.email')<p class="err mt-1">{{ $message }}</p>@enderror</div>
        <fieldset class="sm:col-span-2">
            <legend class="lbl">Peran (boleh lebih dari satu)</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($semuaPeran as $k => $v)
                    <label class="opt min-h-[44px] inline-flex items-center gap-2 px-3"><input type="checkbox" value="{{ $k }}" wire:model.live="f.peran" class="size-5"> {{ $v }}</label>
                @endforeach
            </div>
            @error('f.peran')<p class="err mt-1">{{ $message }}</p>@enderror
            @can('hakakses.atur')<p class="text-[13px] text-muted mt-1">Hak akses tiap peran diatur di <a href="{{ route('admin.hak-akses') }}" wire:navigate class="underline font-semibold">Hak Akses &amp; Peran</a>.</p>@endcan
        </fieldset>
        @if ($perluJurusan)
            <div><label class="lbl" for="uJur">Jurusan (data yang boleh dilihat)</label><select id="uJur" wire:model="f.jurusan_id" class="field"><option value="">Pilih…</option>@foreach ($jurusan as $j)<option value="{{ $j->id }}">{{ $j->nama }}</option>@endforeach</select>@error('f.jurusan_id')<p class="err mt-1">{{ $message }}</p>@enderror</div>
        @endif
        <div class="flex items-end gap-2.5 sm:col-span-2 lg:col-span-3"><button class="btn-primary btn-sm">Simpan</button>@if ($ubahId)<button type="button" wire:click="batal" class="btn-outline btn-sm">Batal</button>@endif</div>
    </form>

    <div class="card p-5 space-y-3">
        <div><label class="lbl" for="uCari">Cari nama atau NIP</label><input id="uCari" wire:model.live.debounce.300ms="cari" class="field max-w-[360px]"></div>
        <div class="overflow-x-auto">
        <table class="tbl min-w-[760px]">
            <thead><tr><th>Nama</th><th>NIP</th><th>Peran</th><th>Sandi</th><th>2FA</th><th></th></tr></thead>
            <tbody>
            @foreach ($semua as $u)
                <tr wire:key="u{{ $u->id }}">
                    <td class="font-semibold">{{ $u->name }}<div class="text-[13px] text-muted font-normal">{{ $u->email }}</div></td>
                    <td class="tabular-nums">{{ $u->nip ?? '—' }}</td>
                    <td>{{ $u->namaPeran() }}{{ $u->jurusan ? ' · '.$u->jurusan->nama : '' }}</td>
                    <td>{{ $u->wajib_ganti_sandi ? 'Masih awal' : 'Sudah diganti' }}</td>
                    <td>{{ $u->two_factor_confirmed_at ? 'Aktif' : 'Belum' }}</td>
                    <td class="whitespace-nowrap">
                        <button wire:click="ubah({{ $u->id }})" class="underline text-[14px] min-h-[44px] px-1">Ubah</button>
                        @if ($u->nip)<button wire:click="setelUlang({{ $u->id }})" wire:confirm="Setel ulang kata sandi {{ $u->name }} ke NIP?" class="underline text-[14px] min-h-[44px] px-1">Setel ulang sandi</button>@endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    </div>
</div>
