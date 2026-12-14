<x-layouts::panada title="Bantuan">
    <section class="max-w-[920px] mx-auto px-4 sm:px-6 py-10 space-y-5">
        <div>
            <h1 class="h2">Butuh bantuan?</h1>
            <p class="mt-2 text-body max-w-[680px]">Tidak bisa masuk, NIM tidak ditemukan, data di draft salah, atau masalah lain? Isi formulir ini. Permintaan Anda diteruskan ke admin jurusan dan bagian akademik, lalu dibalas lewat WhatsApp atau email.</p>
        </div>

        @if ($duplikat)
            <div class="rounded-xl bg-warn-bg text-warn-ink border border-warn-line px-4 py-3 space-y-1" role="alert">
                <p class="font-semibold">Anda sudah melaporkan masalah ini: {{ $duplikat }}</p>
                <p class="text-[15px]">Laporan itu masih ditangani petugas, jadi laporan baru tidak dibuat. Lihat tindak lanjutnya di bawah. Bila ada keterangan tambahan, sampaikan saat petugas menghubungi Anda.</p>
            </div>
        @endif

        {{-- Laporan sebelumnya milik pelapor ini: tampil di atas formulir agar tidak melapor hal yang sama. --}}
        @if ($milik->isNotEmpty())
            <section id="milik" class="card p-5 sm:p-8 space-y-4" aria-labelledby="judulMilik">
                <div>
                    <h2 id="judulMilik" class="font-head font-extrabold text-[20px]">Laporan Anda sebelumnya · {{ $milik->count() }}</h2>
                    @if ($milik->where('status', '!=', 'selesai')->isNotEmpty())
                        <p class="text-body mt-1">Masalah yang sama masih diproses? Tidak perlu melapor lagi; tunggu tindak lanjut di bawah.</p>
                    @endif
                </div>
                @foreach ($milik as $p)
                    <details class="rounded-2xl border border-line p-4 space-y-3" @if ($loop->first || $p->kode === $duplikat) open @endif>
                        <summary class="cursor-pointer list-none min-h-[44px]">@include('partials.ringkas-bantuan', ['p' => $p, 'tanpaPesan' => true])</summary>
                        <div class="space-y-3 pt-3">
                            <p class="whitespace-pre-line bg-cream rounded-xl px-4 py-3 text-[15px]">{{ $p->pesan }}</p>
                            @include('partials.riwayat-bantuan', ['p' => $p])
                        </div>
                    </details>
                @endforeach
            </section>
        @endif

        @if ($terkirim)
            <div class="card p-5 sm:p-8 space-y-3" role="status">
                <p class="ok">✓ Permintaan bantuan terkirim.</p>
                <p class="text-[17px]">Nomor permintaan Anda: <strong class="font-head text-[22px] tracking-wider">{{ $terkirim }}</strong></p>
                <p class="text-body">Simpan nomor ini. Petugas akan menghubungi Anda pada jam kerja (Senin–Jumat). Tindak lanjutnya bisa Anda lihat di halaman ini: masuk sebagai lulusan, atau isi nomor ini dan NIM di bagian <a href="#cek" class="underline font-semibold">Lihat tindak lanjut</a>.</p>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ route('beranda') }}" class="btn-outline">Kembali ke beranda</a>
                    <a href="{{ route('bantuan') }}" class="btn-outline">Kirim permintaan lain</a>
                </div>
            </div>
        @else
            <div class="grid sm:grid-cols-3 gap-3 text-[15px]">
                <div class="card p-4"><p class="font-head font-bold">Tidak bisa masuk?</p><p class="text-body mt-1">Masuk memakai NIM dan tanggal lahir sesuai KTP. 5 kali salah akan mengunci 15 menit.</p></div>
                <div class="card p-4"><p class="font-head font-bold">Mau tahu tahap ijazah?</p><p class="text-body mt-1">Cukup ketik NIM di <a href="{{ route('cek-status') }}" class="underline font-semibold">Cek Status</a>, tanpa masuk.</p></div>
                <div class="card p-4"><p class="font-head font-bold">Data draft salah?</p><p class="text-body mt-1">Pilih <em>Tidak sesuai</em> saat verifikasi draft dan unggah buktinya.</p></div>
            </div>

            <form method="POST" action="{{ route('bantuan.kirim') }}" class="card p-5 sm:p-8 space-y-5" novalidate>
                @csrf
                @if ($errors->any())
                    <p class="err" role="alert">Periksa kembali isian yang ditandai di bawah.</p>
                @endif
                <div class="hidden" aria-hidden="true"><label for="situs">Jangan diisi</label><input id="situs" name="situs" tabindex="-1" autocomplete="off"></div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama" class="lbl">Nama lengkap</label>
                        <input id="nama" name="nama" value="{{ old('nama', auth('lulusan')->user()?->nama) }}" class="field" autocomplete="name" required maxlength="150" @error('nama') aria-invalid="true" aria-describedby="nama-err" @enderror>
                        @error('nama') <p id="nama-err" class="err mt-2">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nim" class="lbl">NIM</label>
                        <input id="nim" name="nim" value="{{ old('nim', auth('lulusan')->user()?->nim) }}" class="field" inputmode="numeric" autocomplete="off" required maxlength="30" placeholder="Contoh: 711490125001" @error('nim') aria-invalid="true" aria-describedby="nim-err" @enderror>
                        @error('nim') <p id="nim-err" class="err mt-2">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="prodi_id" class="lbl">Program studi <span class="font-normal text-muted">(bila NIM tidak ditemukan)</span></label>
                    <select id="prodi_id" name="prodi_id" class="field">
                        <option value="">— Pilih bila tahu —</option>
                        @foreach ($semuaProdi as $p)
                            <option value="{{ $p->id }}" @selected((int) old('prodi_id') === $p->id)>{{ $p->nama_singkat }}{{ $p->kelas === 'RPL' ? ' (RPL)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <fieldset>
                    <legend class="lbl">Masalahnya apa?</legend>
                    <div class="grid sm:grid-cols-2 gap-2">
                        @foreach (\App\Models\PermintaanBantuan::KATEGORI as $k => $label)
                            <label class="opt"><input type="radio" name="kategori" value="{{ $k }}" class="w-5 h-5 accent-teal" @checked(old('kategori', $kategoriAwal) === $k) required> {{ $label }}</label>
                        @endforeach
                    </div>
                    @error('kategori') <p class="err mt-2">{{ $message }}</p> @enderror
                </fieldset>

                <div>
                    <label for="pesan" class="lbl">Ceritakan masalahnya</label>
                    <textarea id="pesan" name="pesan" rows="5" maxlength="2000" class="field py-3" required placeholder="Contoh: Saya sudah memasukkan NIM dan tanggal lahir sesuai KTP tetapi muncul pesan data tidak cocok." @error('pesan') aria-invalid="true" aria-describedby="pesan-err" @enderror>{{ old('pesan') }}</textarea>
                    <p class="text-[13px] text-muted mt-1">Jangan menulis kata sandi, PIN, atau nomor rekening.</p>
                    @error('pesan') <p id="pesan-err" class="err mt-2">{{ $message }}</p> @enderror
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="no_wa" class="lbl">Nomor WhatsApp</label>
                        <input id="no_wa" name="no_wa" value="{{ old('no_wa') }}" class="field" inputmode="tel" autocomplete="tel" placeholder="0812 3456 7890" @error('no_wa') aria-invalid="true" aria-describedby="wa-err" @enderror>
                        @error('no_wa') <p id="wa-err" class="err mt-2">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="lbl">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-err" @enderror>
                        @error('email') <p id="email-err" class="err mt-2">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="text-[13px] text-muted -mt-2">Isi salah satu (atau keduanya) agar petugas bisa membalas.</p>

                <button class="btn-primary w-full sm:w-auto min-h-[54px] text-[17px]">Kirim permintaan bantuan</button>
            </form>
        @endif

        <section id="cek" class="card p-5 sm:p-8 space-y-4" aria-labelledby="judulCek">
            <div>
                <h2 id="judulCek" class="font-head font-extrabold text-[20px]">Lihat tindak lanjut</h2>
                <p class="text-body mt-1">Sudah mengirim permintaan? Masukkan nomor permintaan (BTN-…) dan NIM untuk melihat tanggapan petugas, tanpa perlu masuk.</p>
            </div>
            <form method="POST" action="{{ route('bantuan.cek') }}" class="grid sm:grid-cols-[1fr_1fr_auto] gap-3 items-end" novalidate>
                @csrf
                <div><label for="kode" class="lbl">Nomor permintaan</label>
                    <input id="kode" name="kode" value="{{ old('kode') }}" class="field uppercase" autocomplete="off" autocapitalize="characters" placeholder="BTN-XXXXXX" required></div>
                <div><label for="nim_cek" class="lbl">NIM</label>
                    <input id="nim_cek" name="nim_cek" value="{{ old('nim_cek', auth('lulusan')->user()?->nim) }}" class="field" inputmode="numeric" autocomplete="off" required></div>
                <button class="btn-primary min-h-[48px]">Lihat</button>
            </form>
            @error('kode', 'cek') <p class="err" role="alert">{{ $message }}</p> @enderror
            @if ($dicek)
                <article class="rounded-2xl border border-line p-4 space-y-3" role="status">
                    @include('partials.ringkas-bantuan', ['p' => $dicek])
                    @include('partials.riwayat-bantuan', ['p' => $dicek])
                </article>
            @endif
        </section>
    </section>
</x-layouts::panada>
