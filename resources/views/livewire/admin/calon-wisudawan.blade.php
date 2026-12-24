@php
    use App\Models\CalonWisudawan as Calon;
    use App\Support\Tanggal;
    $aksiInput = $bolehInput && in_array($status, ['draf', 'dikembalikan'], true);
    $aksiValidasi = $bolehValidasi && $status === 'diajukan';
    $bisaPilih = $aksiInput || $aksiValidasi;
@endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <h1 class="h2">Calon wisudawan</h1>
        <p class="text-body mt-1 max-w-[820px]">Admin jurusan mengisi dan mengajukan, admin direktorat memvalidasi. Calon baru masuk daftar lulusan setelah disetujui.</p>
    </div>

    @if (session('pesan'))<p class="ok" role="status">✓ {{ session('pesan') }}</p>@endif
    @if ($gagal)
        <div class="err" role="alert"><p>{{ count($gagal) }} calon tidak diproses:</p><ul class="list-disc pl-5 font-normal">@foreach ($gagal as $x)<li>{{ $x }}</li>@endforeach</ul></div>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3" role="group" aria-label="Status calon">
        @foreach (Calon::STATUS as $k => $v)
            <button type="button" wire:key="st{{ $k }}" wire:click="lihat('{{ $k }}')" aria-pressed="{{ $status === $k ? 'true' : 'false' }}" @class(['card p-3 sm:p-4 text-left', 'ring-2 ring-teal' => $status === $k])>
                <span class="block font-head font-extrabold text-[24px]">{{ $jumlah[$k] }}</span><span class="block text-[14px] sm:text-[15px]">{{ $v }}</span>
            </button>
        @endforeach
    </div>

    @if ($aksiInput)
        <div class="grid lg:grid-cols-2 gap-4 items-stretch">
            <section class="card p-5 space-y-3">
                <h2 class="font-head font-extrabold text-[18px]">Isi satu per satu</h2>
                <p class="text-body text-[15px]">Untuk beberapa orang, atau mengisi lewat HP.</p>
                <button type="button" wire:click="tambah" class="btn-primary">Tambah calon</button>
            </section>
            <form wire:submit="unggah" class="card p-5 space-y-3">
                <h2 class="font-head font-extrabold text-[18px]">Isi banyak lewat Excel</h2>
                <p class="text-body text-[15px]"><a href="{{ route('admin.impor.template') }}" class="underline font-semibold">Unduh template</a>, isi sheet Data, lalu unggah di sini. NIM yang sama diperbarui, tidak digandakan.</p>
                <div><label for="cwBerkas" class="lbl">Berkas Excel (.xlsx)</label>
                    <input id="cwBerkas" type="file" wire:model="berkas" accept=".xlsx,.xls" class="field py-2.5">
                    @error('berkas')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <button class="btn-outline" wire:loading.attr="disabled" wire:target="unggah,berkas"><span wire:loading.remove wire:target="unggah">Unggah</span><span wire:loading wire:target="unggah">Memproses…</span></button>
            </form>
        </div>
    @endif

    @if ($laporan)
        <section class="card p-5 space-y-3" role="status">
            <h2 class="font-head font-extrabold text-[18px]">Hasil unggah</h2>
            @if ($laporan['galat'])
                <p class="err">{{ $laporan['galat'] }}</p>
            @else
                <p class="text-[15px]"><b>{{ $laporan['baru'] }}</b> calon baru · <b>{{ $laporan['diperbarui'] }}</b> diperbarui · <b>{{ count($laporan['ditolak']) }}</b> ditolak</p>
            @endif
            @if ($laporan['ditolak'])
                <div class="overflow-x-auto"><table class="tbl min-w-[560px]"><thead><tr><th>Baris</th><th>NIM</th><th>Nama</th><th>Alasan ditolak</th></tr></thead>
                    <tbody>@foreach ($laporan['ditolak'] as $x)<tr wire:key="t{{ $x['baris'] }}"><td>{{ $x['baris'] }}</td><td>{{ $x['nim'] }}</td><td>{{ $x['nama'] }}</td><td>{{ $x['alasan'] }}</td></tr>@endforeach</tbody></table></div>
                <p class="text-[14px] text-muted">Perbaiki baris itu di Excel lalu unggah ulang berkasnya.</p>
            @endif
        </section>
    @endif

    @if ($bukaForm && $aksiInput)
        <form wire:submit="simpan" class="card p-5 space-y-4 border-2 border-teal scroll-mt-24" wire:key="form-{{ $ubahId ?? 'baru' }}" x-data x-init="$el.scrollIntoView({ block: 'start' })">
            <h2 class="font-head font-extrabold text-[18px]">{{ $ubahId ? 'Ubah calon' : 'Tambah calon' }}</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div><label for="cProdi" class="lbl">Program studi</label>
                    <select id="cProdi" wire:model="form.prodi_id" class="field"><option value="">Pilih…</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}">{{ $p->nama_singkat }}</option>@endforeach</select>@error('form.prodi_id')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cNim" class="lbl">NIM</label><input id="cNim" wire:model="form.nim" inputmode="numeric" class="field">@error('form.nim')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cNama" class="lbl">Nama (sesuai KTP)</label><input id="cNama" wire:model="form.nama" class="field">@error('form.nama')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cTempat" class="lbl">Tempat lahir</label><input id="cTempat" wire:model="form.tempat_lahir" class="field">@error('form.tempat_lahir')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cTgl" class="lbl">Tanggal lahir</label><input id="cTgl" type="date" wire:model="form.tanggal_lahir" class="field">@error('form.tanggal_lahir')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cJk" class="lbl">Jenis kelamin</label>
                    <select id="cJk" wire:model="form.jk" class="field"><option value="">Pilih…</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select>@error('form.jk')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cAgama" class="lbl">Agama</label>
                    <select id="cAgama" wire:model="form.agama" class="field"><option value="">Pilih…</option>@foreach (Calon::AGAMA as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach</select>@error('form.agama')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cIpk" class="lbl">IPK</label><input id="cIpk" wire:model="form.ipk" inputmode="decimal" placeholder="mis. 3,75" class="field">@error('form.ipk')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cPred" class="lbl">Predikat</label>
                    <select id="cPred" wire:model="form.predikat" class="field"><option value="">Pilih…</option>@foreach (Calon::PREDIKAT as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach</select>@error('form.predikat')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cNik" class="lbl">NIK (boleh kosong)</label><input id="cNik" wire:model="form.nik" inputmode="numeric" autocomplete="off" class="field">@error('form.nik')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cWa" class="lbl">No. WhatsApp (boleh kosong)</label><input id="cWa" type="tel" wire:model="form.no_wa" class="field">@error('form.no_wa')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div><label for="cEmail" class="lbl">Email (boleh kosong)</label><input id="cEmail" type="email" wire:model="form.email" class="field">@error('form.email')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2 lg:col-span-3"><label for="cJudul" class="lbl">Judul KTI / skripsi (boleh kosong)</label><input id="cJudul" wire:model="form.judul_tugas_akhir" class="field">@error('form.judul_tugas_akhir')<p class="err mt-2">{{ $message }}</p>@enderror</div>
            </div>
            <div class="flex flex-wrap gap-3"><button class="btn-primary" wire:loading.attr="disabled" wire:target="simpan">Simpan</button><button type="button" wire:click="tutup" class="btn-outline">Tutup</button></div>
        </form>
    @endif

    <section class="card p-5 grid sm:grid-cols-2 gap-3">
        <div><label for="cwProdi" class="lbl">Program studi</label>
            <select id="cwProdi" wire:model.live="prodi" class="field"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}">{{ $p->nama_singkat }}</option>@endforeach</select></div>
        <div><label for="cwCari" class="lbl">Cari nama atau NIM</label><input id="cwCari" wire:model.live.debounce.300ms="cari" class="field"></div>
    </section>

    <section class="space-y-3" aria-labelledby="cwJudul">
        <div class="flex flex-wrap items-center gap-3">
            <h2 id="cwJudul" class="flex-1 font-head font-extrabold text-[18px]">{{ Calon::STATUS[$status] }}: {{ $daftar->count() }} calon</h2>
            @if ($bisaPilih && $daftar->isNotEmpty())
                <button type="button" wire:click="pilihSemua" class="btn-outline btn-sm">{{ count($pilih) === $daftar->count() ? 'Batal pilih' : 'Pilih semua' }}</button>
            @endif
            @if ($aksiInput && $daftar->isNotEmpty())
                <button type="button" wire:click="ajukan" wire:confirm="Ajukan {{ count($pilih) }} calon ke admin direktorat? Setelah diajukan, data terkunci sampai divalidasi." class="btn-primary btn-sm" @disabled(! $pilih)>Ajukan {{ count($pilih) }} terpilih</button>
            @endif
        </div>

        @if ($aksiValidasi && $daftar->isNotEmpty())
            <div class="card p-5 grid lg:grid-cols-2 gap-5">
                <div class="space-y-3">
                    <div><label for="cwGel" class="lbl">Setujui ke gelombang yudisium</label>
                        <select id="cwGel" wire:model="gelombangId" class="field"><option value="">Pilih…</option>@foreach ($semuaGelombang as $g)<option value="{{ $g->id }}">{{ $g->nama }} · {{ $g->calon() ? $g->tanggal_lulus->year.', SK belum terbit' : 'yudisium '.Tanggal::indo($g->tanggal_lulus) }}</option>@endforeach</select>
                        @error('gelombangId')<p class="err mt-2">{{ $message }}</p>@enderror
                        <p class="text-[13px] text-muted mt-1">Gelombang baru dibuat di <a href="{{ route('admin.master') }}" class="underline">Data Master</a>.</p></div>
                    <button type="button" wire:click="setujui" wire:confirm="Setujui {{ count($pilih) }} calon? Data langsung masuk daftar lulusan gelombang yang dipilih." class="btn-primary" @disabled(! $pilih)>Setujui {{ count($pilih) }} terpilih</button>
                </div>
                <div class="space-y-3">
                    <div><label for="cwCatatan" class="lbl">Atau kembalikan dengan catatan</label>
                        <textarea id="cwCatatan" wire:model="catatan" rows="2" class="field py-3" placeholder="mis. Nama tidak sesuai KTP"></textarea>
                        @error('catatan')<p class="err mt-2">{{ $message }}</p>@enderror</div>
                    <button type="button" wire:click="kembalikan" class="btn-outline" @disabled(! $pilih)>Kembalikan {{ count($pilih) }} terpilih</button>
                </div>
            </div>
        @endif

        <div class="card relative overflow-x-auto">
            <table class="tbl min-w-[980px]">
                <thead><tr>@if ($bisaPilih)<th class="w-12"><span class="sr-only">Pilih</span></th>@endif<th>Nama</th><th>Program studi</th><th>Lahir</th><th>Agama</th><th>IPK, predikat</th><th>NIK</th><th>Pemeriksaan</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $c)
                        @php $kurang = $c->kurang(); $periksa = $c->periksa(); @endphp
                        <tr wire:key="c{{ $c->id }}">
                            @if ($bisaPilih)<td><label class="inline-flex items-center justify-center w-11 h-11 -m-2"><span class="sr-only">Pilih {{ $c->nama }}</span><input type="checkbox" wire:model.live="pilih" value="{{ $c->id }}" class="w-5 h-5 accent-teal"></label></td>@endif
                            <td><b>{{ $c->nama }}</b> ({{ $c->jk ?: '?' }})<br><span class="text-[13px] text-muted">{{ $c->nim }}</span></td>
                            <td>{{ $c->prodi->nama_singkat }}<br><span class="text-[13px] text-muted">diisi {{ $c->penginput?->name ?? '–' }}</span></td>
                            <td>{{ $c->tempat_lahir ?: '–' }}, {{ Tanggal::indo(\Illuminate\Support\Carbon::parse($c->tanggal_lahir)) }}</td>
                            <td>{{ $c->agama ?: '–' }}</td>
                            <td>{{ $c->ipk !== null ? str_replace('.', ',', $c->ipk) : '–' }}<br>{{ $c->predikat ?: '–' }}</td>
                            <td class="whitespace-nowrap">{{ \App\Models\Lulusan::samarkanNik($c->nik) }}</td>
                            <td class="text-[14px]">
                                @if ($c->catatan_validasi)<p><b>Catatan direktorat:</b> {{ $c->catatan_validasi }}</p>@endif
                                @if ($kurang)<p class="text-warn-ink"><b>Wajib dilengkapi:</b> {{ implode(', ', $kurang) }}</p>@endif
                                @if ($periksa)<p class="text-warn-ink">{{ ucfirst(implode('; ', $periksa)) }}</p>@endif
                                @if (! $kurang && ! $periksa)<span class="pill bg-teal-soft text-teal-ink">Lengkap</span>@endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($aksiInput)
                                    <button type="button" wire:click="ubah({{ $c->id }})" class="btn-outline btn-sm">Ubah</button>
                                    <button type="button" wire:click="hapus({{ $c->id }})" wire:confirm="Hapus {{ $c->nama }} dari daftar calon?" class="underline text-[14px] min-h-[44px] px-2">Hapus</button>
                                @elseif ($c->lulusan_id && $bolehProfil)
                                    <a href="{{ route('admin.lulusan', $c->lulusan_id) }}" class="btn-outline btn-sm">Profil</a>
                                @else
                                    –
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $bisaPilih ? 9 : 8 }}" class="text-muted">Belum ada calon berstatus “{{ Calon::STATUS[$status] }}”.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
