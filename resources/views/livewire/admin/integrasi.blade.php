@php use App\Models\KlienIntegrasi; use App\Support\Tanggal; use Illuminate\Support\Carbon; @endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Integrasi aplikasi</h1>
        <p class="text-body mt-1 max-w-[820px]">Aplikasi lain membaca data PANADA lewat API dengan token sendiri. NIK, PIN, tanggal lahir, email, dan nomor WhatsApp tidak pernah dikirim. Satu-satunya data yang boleh masuk adalah riwayat organisasi dari BRUDEL.</p>
    </div>

    @if ($tokenTampil)
        <section class="card p-5 space-y-3 border-2 border-teal" role="status" x-data="{ tersalin: false }">
            <h2 class="font-head font-extrabold text-[18px]">Token untuk {{ $tokenUntuk }}</h2>
            <p class="text-[15px]">Salin sekarang. Token ini hanya tampil sekali dan tidak bisa dilihat lagi.</p>
            <label for="token" class="sr-only">Token</label>
            <input id="token" x-ref="t" readonly value="{{ $tokenTampil }}" class="field font-mono" x-on:focus="$el.select()">
            <button type="button" class="btn-primary" x-on:click="$refs.t.select(); (navigator.clipboard ? navigator.clipboard.writeText($refs.t.value) : Promise.resolve(document.execCommand('copy'))).then(() => tersalin = true)"><span x-text="tersalin ? '✓ Tersalin' : 'Salin token'">Salin token</span></button>
        </section>
    @endif

    <form wire:submit="buat" class="card p-5 space-y-4">
        <h2 class="font-head font-extrabold text-[18px]">Daftarkan aplikasi</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label for="iNama" class="lbl">Nama aplikasi</label><input id="iNama" wire:model="nama" class="field">@error('nama')<p class="err mt-2">{{ $message }}</p>@enderror</div>
            <div><label for="iPj" class="lbl">Penanggung jawab</label><input id="iPj" wire:model="penanggungJawab" class="field">@error('penanggungJawab')<p class="err mt-2">{{ $message }}</p>@enderror</div>
            <div><label for="iIp" class="lbl">Alamat IP server (boleh kosong)</label><input id="iIp" wire:model="alamatIp" class="field" placeholder="mis. 203.0.113.10" aria-describedby="iIpKet">
                <p id="iIpKet" class="text-[13px] text-muted mt-1">Kalau diisi, token hanya berlaku dari alamat ini. Pisahkan dengan koma.</p>@error('alamatIp')<p class="err mt-2">{{ $message }}</p>@enderror</div>
            <div><label for="iExp" class="lbl">Berlaku sampai (boleh kosong)</label><input id="iExp" type="date" wire:model="kedaluwarsa" class="field">@error('kedaluwarsa')<p class="err mt-2">{{ $message }}</p>@enderror</div>
        </div>
        <fieldset class="space-y-2">
            <legend class="lbl">Izin token</legend>
            @foreach (KlienIntegrasi::IZIN as $k => $v)
                <label class="flex items-center gap-3 min-h-[44px]"><input type="checkbox" wire:model="izin" value="{{ $k }}" class="w-5 h-5 accent-teal shrink-0"><span>{{ $v }}</span></label>
            @endforeach
            @error('izin')<p class="err">{{ $message }}</p>@enderror
        </fieldset>
        <button class="btn-primary" wire:loading.attr="disabled" wire:target="buat">Buat token</button>
    </form>

    <section class="space-y-3">
        <h2 class="font-head font-extrabold text-[18px]">Aplikasi terdaftar</h2>
        <div class="card relative overflow-x-auto">
            <table class="tbl min-w-[900px]">
                <thead><tr><th>Aplikasi</th><th>Token</th><th>Data</th><th>Alamat IP</th><th>Pemakaian 30 hari</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($klien as $k)
                        <tr wire:key="k{{ $k->id }}">
                            <td><b>{{ $k->nama }}</b><br><span class="text-[13px] text-muted">{{ $k->penanggung_jawab }}</span></td>
                            <td class="font-mono text-[14px]">{{ $k->token_awal }}…</td>
                            <td class="text-[14px]">{{ implode(', ', $k->izin) }}</td>
                            <td class="text-[14px]">{{ $k->alamat_ip ? implode(', ', $k->alamat_ip) : 'Semua' }}</td>
                            <td class="text-[14px]">{{ number_format($pemakaian[$k->id]->n ?? 0, 0, ',', '.') }} permintaan, {{ (int) ($pemakaian[$k->id]->gagal ?? 0) }} gagal<br><span class="text-muted">{{ $k->terakhir_dipakai_at ? 'terakhir '.$k->terakhir_dipakai_at->format('d/m/Y H.i') : 'belum pernah dipakai' }}</span></td>
                            <td><span class="pill {{ $k->berlaku() ? 'bg-teal-soft text-teal-ink' : 'bg-warn-bg text-warn-ink' }}">{{ ! $k->aktif ? 'Dimatikan' : ($k->berlaku() ? 'Aktif' : 'Kedaluwarsa') }}</span>
                                @if ($k->kedaluwarsa_at)<br><span class="text-[13px] text-muted">sampai {{ Tanggal::indo($k->kedaluwarsa_at) }}</span>@endif</td>
                            <td class="whitespace-nowrap">
                                <button type="button" wire:click="ubahAktif({{ $k->id }})" @if ($k->aktif) wire:confirm="Matikan akses {{ $k->nama }}? Aplikasi itu langsung tidak bisa mengambil data." @endif class="btn-outline btn-sm">{{ $k->aktif ? 'Matikan' : 'Aktifkan' }}</button>
                                <button type="button" wire:click="gantiToken({{ $k->id }})" wire:confirm="Ganti token {{ $k->nama }}? Token lama langsung tidak berlaku." class="underline text-[14px] min-h-[44px] px-2">Ganti token</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">Belum ada aplikasi terdaftar, jadi API belum bisa diakses siapa pun.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($log->isNotEmpty())
        <section class="space-y-3">
            <h2 class="font-head font-extrabold text-[18px]">20 permintaan terakhir</h2>
            <div class="card relative overflow-x-auto">
                <table class="tbl min-w-[700px]">
                    <thead><tr><th>Waktu</th><th>Aplikasi</th><th>Alamat</th><th>Jawaban</th><th>IP</th></tr></thead>
                    <tbody>@foreach ($log as $x)<tr wire:key="g{{ $x->id }}"><td class="whitespace-nowrap">{{ Carbon::parse($x->terjadi_at)->format('d/m/Y H.i.s') }}</td><td>{{ $x->nama }}</td><td class="font-mono text-[13px] break-all">{{ $x->alamat }}</td><td>{{ $x->kode_jawaban }}</td><td>{{ $x->ip }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </section>
    @endif
</div>
