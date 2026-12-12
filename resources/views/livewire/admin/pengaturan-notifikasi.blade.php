<div class="max-w-[1100px] mx-auto px-4 sm:px-6 py-6 space-y-5">
    <div>
        <h1 class="h2">Pengaturan Notifikasi</h1>
        <p class="text-muted mt-1">Email (SMTP) dan WhatsApp untuk pemberitahuan ke lulusan: draft dikembalikan, ijazah siap diambil, pengingat tracer study.</p>
    </div>
    @if (session('pesan'))<p class="ok" role="status">{{ session('pesan') }}</p>@endif

    <form wire:submit="simpan" class="space-y-5">
        {{-- ================= EMAIL ================= --}}
        <section class="card p-5 space-y-4">
            <div class="flex items-center gap-3">
                <h2 class="font-head font-bold text-[18px] flex-1">Email (SMTP)</h2>
                @if ($f['mail_host'])<span class="pill bg-teal-soft text-teal-ink">Aktif</span>@else<span class="pill bg-warn-bg text-warn-ink">Belum diisi</span>@endif
            </div>

            <details class="rounded-xl border border-line p-4 bg-cream/40">
                <summary class="font-semibold cursor-pointer min-h-[44px] flex items-center">Cara mengisi</summary>
                <div class="text-[15px] space-y-3 mt-2">
                    <div>
                        <p class="font-semibold">Gmail / Google Workspace kampus</p>
                        <ol class="list-decimal pl-5 space-y-1">
                            <li>Masuk ke akun pengirim (mis. akun email resmi bagian akademik), aktifkan <b>Verifikasi 2 Langkah</b> di <span class="font-mono">myaccount.google.com → Keamanan</span>.</li>
                            <li>Buka <span class="font-mono">myaccount.google.com/apppasswords</span>, buat sandi aplikasi bernama "PANADA", salin 16 hurufnya.</li>
                            <li>Isi: Server <span class="font-mono">smtp.gmail.com</span>, Port <span class="font-mono">587</span>, Enkripsi <b>TLS</b>, Nama pengguna = alamat email itu, Kata sandi = sandi aplikasi 16 huruf (bukan kata sandi Gmail).</li>
                            <li>Alamat pengirim harus sama dengan akun itu.</li>
                        </ol>
                    </div>
                    <div>
                        <p class="font-semibold">Email server kampus / hosting (cPanel, Zimbra)</p>
                        <p>Minta ke tim TI: nama server SMTP (mis. <span class="font-mono">mail.poltekkes-manado.ac.id</span>), port (587 + TLS atau 465 + SSL), serta akun dan kata sandi kotak surat pengirim (mis. <span class="font-mono">noreply@…</span>).</p>
                    </div>
                    <p class="text-muted">Setelah menyimpan, tekan <b>Kirim email uji</b>. Bila gagal, pesan galat dari server email ditampilkan di bawah tombol.</p>
                </div>
            </details>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="sm:col-span-2"><label class="lbl" for="mHost">Server SMTP</label><input id="mHost" wire:model="f.mail_host" class="field" placeholder="smtp.gmail.com" autocomplete="off">@error('f.mail_host')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="mPort">Port</label><input id="mPort" wire:model="f.mail_port" class="field" inputmode="numeric" placeholder="587">@error('f.mail_port')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="mEnk">Enkripsi</label><select id="mEnk" wire:model="f.mail_enkripsi" class="field"><option value="tls">TLS (port 587)</option><option value="ssl">SSL (port 465)</option></select></div>
                <div class="sm:col-span-2"><label class="lbl" for="mUser">Nama pengguna</label><input id="mUser" wire:model="f.mail_username" class="field" placeholder="akademik@poltekkes-manado.ac.id" autocomplete="off">@error('f.mail_username')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2">
                    <label class="lbl" for="mPass">Kata sandi SMTP</label>
                    <input id="mPass" type="password" wire:model="mailPassword" class="field" autocomplete="new-password" placeholder="{{ $adaSandi ? '•••••••• (tersimpan — kosongkan bila tidak diubah)' : 'Sandi aplikasi / kata sandi kotak surat' }}">
                    @error('mailPassword')<p class="err mt-1">{{ $message }}</p>@enderror
                    @if ($adaSandi)<label class="flex gap-2 items-center text-[14px] mt-2 min-h-[44px]"><input type="checkbox" wire:model="hapusMailPassword" class="size-5"> Hapus kata sandi tersimpan</label>@endif
                </div>
                <div class="sm:col-span-2"><label class="lbl" for="mFrom">Alamat pengirim</label><input id="mFrom" type="email" wire:model="f.mail_from_address" class="field">@error('f.mail_from_address')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="lbl" for="mName">Nama pengirim</label><input id="mName" wire:model="f.mail_from_name" class="field">@error('f.mail_from_name')<p class="err mt-1">{{ $message }}</p>@enderror</div>
            </div>
        </section>

        {{-- ================= WHATSAPP ================= --}}
        <section class="card p-5 space-y-4">
            <div class="flex items-center gap-3">
                <h2 class="font-head font-bold text-[18px] flex-1">WhatsApp</h2>
                @if ($f['wa_gateway'])<span class="pill bg-teal-soft text-teal-ink">Aktif</span>@else<span class="pill bg-warn-bg text-warn-ink">Belum diisi</span>@endif
            </div>

            <details class="rounded-xl border border-line p-4 bg-cream/40">
                <summary class="font-semibold cursor-pointer min-h-[44px] flex items-center">Cara mengisi</summary>
                <div class="text-[15px] space-y-3 mt-2">
                    <div>
                        <p class="font-semibold">Fonnte (fonnte.com)</p>
                        <ol class="list-decimal pl-5 space-y-1">
                            <li>Daftar di fonnte.com, menu <b>Device → Add device</b>, isi nomor WA pengirim (sebaiknya nomor khusus kampus, bukan nomor pribadi).</li>
                            <li>Tekan <b>Connect</b>, pindai kode QR dari WhatsApp di HP pengirim (Perangkat tertaut → Tautkan perangkat).</li>
                            <li>Salin <b>Token</b> perangkat itu.</li>
                            <li>Isi: Alamat gateway <span class="font-mono">https://api.fonnte.com/send</span>, Token = token tadi.</li>
                        </ol>
                    </div>
                    <div>
                        <p class="font-semibold">Wablas atau gateway lain</p>
                        <p>Isi alamat kirim pesan dari dokumentasi gateway (mis. <span class="font-mono">https://jkt.wablas.com/api/send-message</span>) dan token API-nya. Gateway harus menerima POST berisi <span class="font-mono">target</span> dan <span class="font-mono">message</span> dengan token di header Authorization.</p>
                    </div>
                    <p class="text-muted">Tanpa gateway, aplikasi tetap menampilkan tombol wa.me untuk dikirim manual oleh petugas.</p>
                </div>
            </details>

            <div class="grid sm:grid-cols-2 gap-3">
                <div><label class="lbl" for="wGw">Alamat gateway</label><input id="wGw" wire:model="f.wa_gateway" class="field" placeholder="https://api.fonnte.com/send" autocomplete="off">@error('f.wa_gateway')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div>
                    <label class="lbl" for="wTok">Token</label>
                    <input id="wTok" type="password" wire:model="waToken" class="field" autocomplete="new-password" placeholder="{{ $adaToken ? '•••••••• (tersimpan — kosongkan bila tidak diubah)' : 'Token dari dasbor gateway' }}">
                    @error('waToken')<p class="err mt-1">{{ $message }}</p>@enderror
                    @if ($adaToken)<label class="flex gap-2 items-center text-[14px] mt-2 min-h-[44px]"><input type="checkbox" wire:model="hapusWaToken" class="size-5"> Hapus token tersimpan</label>@endif
                </div>
            </div>
        </section>

        <div class="flex items-center gap-3">
            <button class="btn-primary" wire:loading.attr="disabled" wire:target="simpan">Simpan pengaturan</button>
            <p class="text-[14px] text-muted">Kata sandi dan token disimpan terenkripsi dan tidak ditampilkan lagi.</p>
        </div>
    </form>

    {{-- ================= UJI ================= --}}
    <section class="card p-5 space-y-4">
        <h2 class="font-head font-bold text-[18px]">Kirim pesan uji</h2>
        <div class="grid sm:grid-cols-2 gap-5">
            <form wire:submit="kirimEmailUji" class="space-y-2">
                <label class="lbl" for="uEmail">Email tujuan</label>
                <input id="uEmail" type="email" wire:model="ujiEmail" class="field" placeholder="nama@contoh.com">
                @error('ujiEmail')<p class="err">{{ $message }}</p>@enderror
                <button class="btn-outline btn-sm" wire:loading.attr="disabled" wire:target="kirimEmailUji"><span wire:loading.remove wire:target="kirimEmailUji">Kirim email uji</span><span wire:loading wire:target="kirimEmailUji">Mengirim…</span></button>
            </form>
            <form wire:submit="kirimWaUji" class="space-y-2">
                <label class="lbl" for="uWa">Nomor WhatsApp tujuan</label>
                <input id="uWa" wire:model="ujiWa" class="field" inputmode="tel" placeholder="08…">
                @error('ujiWa')<p class="err">{{ $message }}</p>@enderror
                <button class="btn-outline btn-sm" wire:loading.attr="disabled" wire:target="kirimWaUji"><span wire:loading.remove wire:target="kirimWaUji">Kirim WA uji</span><span wire:loading wire:target="kirimWaUji">Mengirim…</span></button>
            </form>
        </div>
    </section>
</div>
