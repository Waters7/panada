@php use App\Support\Tanggal; @endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 space-y-5">
    <div>
        <h1 class="h2">Data master</h1>
        <p class="text-body mt-1">{{ $pt?->nama }} · Kode PT {{ $pt?->kode_pt }} · {{ $pt?->kota }}{{ $boleh ? '' : ' · tampilan baca saja' }}</p>
    </div>

    <nav class="subnav flex gap-2 overflow-x-auto pb-1" aria-label="Bagian data master">
        @foreach (['gelombang' => 'Gelombang yudisium', 'prodi' => 'Program studi', 'ttd' => 'Penandatangan', 'printer' => 'Profil printer', 'sk' => 'Dokumen SK'] as $k => $lbl)
            <a href="#" wire:click.prevent="$set('tab', '{{ $k }}')" @if ($tab === $k) aria-current="page" @endif>{{ $lbl }}</a>
        @endforeach
    </nav>

    @if ($tab === 'gelombang')
        @if ($boleh)
            <form wire:submit="simpanGel" class="card p-5 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="sm:col-span-2 lg:col-span-4">
                    <h2 class="font-head font-bold text-[18px]">{{ $gelId ? 'Ubah gelombang' : 'Gelombang baru' }}</h2>
                    <p class="text-[14px] text-muted">Sebelum draft ijazah dibuka: pilih gelombang (wisuda bisa dua kali setahun), isi tanggal ijazah sesuai pelaksanaan, lalu centang "Buka draft". Tanggal ijazah tercetak di draft dan ijazah.</p>
                </div>
                <div><label class="lbl" for="gNama">Gelombang</label><input id="gNama" wire:model="gel.nama" class="field" list="daftarTahap" placeholder="Tahap I / Tahap II"><datalist id="daftarTahap"><option value="Tahap I"><option value="Tahap II"><option value="Tahap III"></datalist>@error('gel.nama')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="gTa">Tahun akademik</label><input id="gTa" wire:model="gel.tahun_akademik" class="field" placeholder="2025/2026">@error('gel.tahun_akademik')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div class="lg:col-span-2"><label class="lbl" for="gSk">Nomor SK</label><input id="gSk" wire:model="gel.nomor_sk" class="field" placeholder="HK.02.03/F.XXX/3751/2026"></div>
                <div><label class="lbl" for="gTsk">Tanggal SK</label><input id="gTsk" type="date" wire:model="gel.tanggal_sk" class="field"></div>
                <div><label class="lbl" for="gTl">Tanggal lulus (yudisium)</label><input id="gTl" type="date" wire:model="gel.tanggal_lulus" class="field">@error('gel.tanggal_lulus')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="gTi">Tanggal ijazah</label><input id="gTi" type="date" wire:model="gel.tanggal_ijazah" class="field">@error('gel.tanggal_ijazah')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="gTw">Tanggal wisuda</label><input id="gTw" type="date" wire:model="gel.tanggal_wisuda" class="field"></div>
                <div><label class="lbl" for="gBv">Batas verifikasi draft</label><input id="gBv" type="date" wire:model="gel.batas_verifikasi" class="field"></div>
                <label class="sm:col-span-2 lg:col-span-4 flex gap-3 items-start rounded-xl border border-line p-3 min-h-[44px]">
                    <input type="checkbox" wire:model="gel.draft_dibuka" class="w-5 h-5 mt-0.5 accent-teal shrink-0">
                    <span><span class="font-semibold">Buka draft ijazah untuk lulusan gelombang ini</span><br><span class="text-[14px] text-muted">Selama belum dicentang, lulusan melihat "Draft ijazah belum dibuka" dan kesempatan membuka draft tidak terpakai.</span></span>
                </label>
                <label class="sm:col-span-2 lg:col-span-4 flex gap-3 items-start rounded-xl border border-line p-3 min-h-[44px]">
                    <input type="checkbox" wire:model="gel.tanggal_sementara" class="w-5 h-5 mt-0.5 accent-teal shrink-0">
                    <span><span class="font-semibold">Tanggal lulus masih perkiraan</span><br><span class="text-[14px] text-muted">Untuk wadah tahun berikutnya. Hapus centang setelah tanggal yudisium ditetapkan; nomor SK, tanggal ijazah, dan draft baru bisa diisi sesudahnya.</span></span>
                </label>
                @error('gel.tanggal_sementara')<p class="err sm:col-span-2 lg:col-span-4">{{ $message }}</p>@enderror
                <div class="sm:col-span-2"><label class="lbl" for="gSp">Tahap sumpah profesi (naskah)</label>
                    <select id="gSp" wire:model="gel.tahap_sumprof" class="field">
                        <option value="">— belum ada —</option>
                        @foreach (\App\Enums\TahapSumprof::cases() as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                    </select>
                    <p class="text-[14px] text-muted mt-1">Pembuatan → Penandatanganan → Cetak → Dapat diambil. Tampil di halaman lulusan dan Cek Status.</p></div>
                @error('gel.tanggal_ijazah')<p class="err sm:col-span-2 lg:col-span-4">{{ $message }}</p>@enderror
                <div class="sm:col-span-2 lg:col-span-3 flex items-end gap-2.5"><button class="btn-primary btn-sm">Simpan</button>@if ($gelId)<button type="button" wire:click="kosongkanGel" class="btn-outline btn-sm">Batal</button>@endif</div>
            </form>
        @endif
        <div class="card p-5 overflow-x-auto">
            <table class="tbl min-w-[720px]">
                <thead><tr><th>Gelombang</th><th>Nomor SK</th><th>Lulus</th><th>Ijazah</th><th>Wisuda</th><th>Draft</th><th>Sumprof</th><th class="text-right">Lulusan</th><th></th></tr></thead>
                <tbody>
                @foreach ($gelombang as $g)
                    <tr>
                        <td class="font-semibold">{{ $g->nama }}<div class="text-[13px] text-muted">{{ $g->tahun_akademik }}</div></td>
                        <td>{{ $g->nomor_sk ?? '—' }}</td>
                        <td>{{ $g->ketTanggal() }}</td>
                        <td>{{ Tanggal::indo($g->tanggal_ijazah) ?: '—' }}</td>
                        <td>{{ Tanggal::indo($g->tanggal_wisuda) ?: '—' }}</td>
                        <td>@if ($g->draftSiap())<span class="pill bg-teal-soft text-teal-ink">Dibuka</span>@elseif (! $g->tanggal_ijazah)<span class="pill bg-warn-bg text-warn-ink">Isi tanggal ijazah</span>@else<span class="pill bg-cream">Ditutup</span>@endif</td>
                        <td>@if ($g->tahap_sumprof)<span class="pill {{ $g->tahap_sumprof === \App\Enums\TahapSumprof::DapatDiambil ? 'bg-teal-soft text-teal-ink' : 'bg-cream' }}">{{ $g->tahap_sumprof->label() }}</span>@else — @endif</td>
                        <td class="text-right">{{ $g->lulusan_count }}</td>
                        <td>@if ($boleh)<button wire:click="ubahGel({{ $g->id }})" class="underline text-[14px] min-h-[44px]">Ubah</button>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'prodi')
        @if ($prodiId && $boleh)
            <form wire:submit="simpanProdi" class="card p-5 grid sm:grid-cols-2 gap-3">
                <h2 class="sm:col-span-2 font-head font-bold text-[18px]">Ubah program studi</h2>
                <div><label class="lbl" for="pKode">Kode prodi (5 digit)</label><input id="pKode" wire:model="prodiForm.kode_prodi" class="field" inputmode="numeric">@error('prodiForm.kode_prodi')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="pSingkat">Nama singkat</label><input id="pSingkat" wire:model="prodiForm.nama_singkat" class="field"></div>
                <div class="sm:col-span-2"><label class="lbl" for="pResmi">Nama resmi (dicetak di ijazah)</label><input id="pResmi" wire:model="prodiForm.nama_resmi" class="field">@error('prodiForm.nama_resmi')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="lbl" for="pGelar">Gelar dan singkatan</label><input id="pGelar" wire:model="prodiForm.gelar" class="field">@error('prodiForm.gelar')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="pRekap">Label rekap tracer</label><input id="pRekap" wire:model="prodiForm.label_rekap_tracer" class="field"></div>
                <div><label class="lbl" for="pKues">Label prodi di kuesioner tracer</label><input id="pKues" wire:model="prodiForm.label_tracer_kuesioner" class="field"></div>
                <label class="flex items-center gap-2 min-h-[44px]"><input type="checkbox" wire:model="prodiForm.wajib_sumpah" class="w-5 h-5 accent-teal">Wajib sumpah profesi</label>
                <div><label class="lbl" for="pOp">Organisasi profesi (saksi sumpah)</label>
                    <select id="pOp" wire:model="prodiForm.organisasi_profesi_id" class="field"><option value="">—</option>
                        @foreach (\App\Models\OrganisasiProfesi::orderBy('singkatan')->get() as $o)<option value="{{ $o->id }}">{{ $o->singkatan }} · {{ $o->nama }}</option>@endforeach
                    </select></div>
                <div><label class="lbl" for="pJudul">Judul naskah sumpah</label><input id="pJudul" wire:model="prodiForm.sumpah_judul" class="field" placeholder="mis. TENAGA VOKASI FARMASI"></div>
                <div class="sm:col-span-2"><label class="lbl" for="pProfesi">Nama profesi di naskah ("… sumpah Profesi ___")</label><input id="pProfesi" wire:model="prodiForm.sumpah_profesi" class="field" placeholder="mis. Tenaga Vokasi Farmasi"></div>
                <div class="sm:col-span-2 flex gap-2.5"><button class="btn-primary btn-sm">Simpan</button><button type="button" wire:click="$set('prodiId', null)" class="btn-outline btn-sm">Batal</button></div>
            </form>
        @endif
        <div class="card p-5 overflow-x-auto">
            <table class="tbl min-w-[820px]">
                <thead><tr><th>Kode</th><th>Program studi</th><th>Jurusan</th><th>Kelas</th><th>Gelar</th><th></th></tr></thead>
                <tbody>
                @foreach ($prodi as $p)
                    <tr>
                        <td class="{{ $p->kode_prodi ? '' : 'text-warn-ink font-bold' }}">{{ $p->kode_prodi ?? 'belum ada' }}</td>
                        <td><span class="font-semibold">{{ $p->nama_singkat }}</span><div class="text-[13px] text-muted">{{ $p->nama_resmi }}</div></td>
                        <td>{{ $p->jurusan->nama }}</td>
                        <td>{{ $p->kelas }}</td>
                        <td>{{ $p->gelar }}</td>
                        <td>@if ($boleh)<button wire:click="ubahProdi({{ $p->id }})" class="underline text-[14px] min-h-[44px]">Ubah</button>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'ttd')
        @if ($boleh)
            <form wire:submit="simpanTtd" class="card p-5 grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div class="sm:col-span-2 lg:col-span-3">
                    <h2 class="font-head font-bold text-[18px]">{{ $ttdId ? 'Ubah penandatangan' : 'Tambah / ganti penandatangan' }}</h2>
                    <p class="text-[14px] text-muted">{{ $ttdId ? 'Untuk memperbaiki salah ketik nama, gelar, NIP, atau masa jabatan.' : 'Ketua jurusan diganti? Tambahkan pejabat baru dengan tanggal mulai menjabat; pejabat lama otomatis diakhiri sehari sebelumnya.' }} Nama &amp; gelar ditulis persis seperti di ijazah.</p>
                </div>
                <div><label class="lbl" for="tJab">Jabatan</label><select id="tJab" wire:model.live="ttd.jabatan" class="field">@foreach (\App\Models\Penandatangan::JABATAN as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                @if ($ttd['jabatan'] === 'kajur')
                    <div><label class="lbl" for="tJur">Jurusan</label><select id="tJur" wire:model="ttd.jurusan_id" class="field"><option value="">Pilih…</option>@foreach ($jurusan as $j)<option value="{{ $j->id }}">{{ $j->nama }}</option>@endforeach</select>@error('ttd.jurusan_id')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                @endif
                <div><label class="lbl" for="tNama">Nama dan gelar</label><input id="tNama" wire:model="ttd.nama_gelar" class="field">@error('ttd.nama_gelar')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="tNip">NIP</label><input id="tNip" wire:model="ttd.nip" class="field">@error('ttd.nip')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="tMulai">Mulai menjabat</label><input id="tMulai" type="date" wire:model="ttd.mulai" class="field">@error('ttd.mulai')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="tSel">Selesai (kosong = masih menjabat)</label><input id="tSel" type="date" wire:model="ttd.selesai" class="field">@error('ttd.selesai')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div class="flex items-end gap-2"><button class="btn-primary btn-sm">{{ $ttdId ? 'Simpan perubahan' : 'Tambah' }}</button>@if ($ttdId)<button type="button" wire:click="batalTtd" class="btn-outline btn-sm">Batal</button>@endif</div>
            </form>
        @endif
        <div class="card p-5 overflow-x-auto">
            <table class="tbl min-w-[760px]">
                <thead><tr><th>Jabatan</th><th>Nama</th><th>NIP</th><th>Masa jabatan</th><th></th></tr></thead>
                <tbody>
                @foreach ($penandatangan as $p)
                    <tr x-data="{ tgl: '' }">
                        <td>{{ \App\Models\Penandatangan::JABATAN[$p->jabatan] }}{{ $p->jurusan ? ' '.$p->jurusan->nama : '' }}</td>
                        <td class="font-semibold">{{ $p->nama_gelar }}</td>
                        <td>{{ $p->nip }}</td>
                        <td>{{ Tanggal::indo($p->mulai) }} – {{ $p->selesai ? Tanggal::indo($p->selesai) : 'sekarang' }}</td>
                        <td>
                            @if ($boleh)
                                <button wire:click="ubahTtd({{ $p->id }})" class="underline text-[14px] min-h-[44px] mr-2">Ubah</button>
                            @endif
                            @if ($boleh && ! $p->selesai)
                                <div class="inline-flex gap-2 items-center"><label class="sr-only" for="akh{{ $p->id }}">Tanggal selesai</label><input id="akh{{ $p->id }}" type="date" x-model="tgl" class="field min-h-[44px] w-[170px]"><button x-on:click="$wire.akhiriJabatan({{ $p->id }}, tgl)" class="underline text-[14px] min-h-[44px]">Akhiri</button></div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="text-[13px] text-muted mt-3">Ijazah memakai pejabat yang aktif pada tanggal ijazah gelombangnya, jadi pejabat lama tetap tercetak benar untuk gelombang lama.</p>
        </div>
    @endif

    @if ($tab === 'printer')
        @if ($boleh)
            <form wire:submit="simpanPrinter" class="card p-5 grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div class="lg:col-span-2"><label class="lbl" for="prNama">Nama profil</label><input id="prNama" wire:model="printer.nama" class="field" placeholder="Epson L1300 Akademik">@error('printer.nama')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="prX">Geser X (mm)</label><input id="prX" type="number" step="0.1" wire:model="printer.offset_x_mm" class="field"></div>
                <div><label class="lbl" for="prY">Geser Y (mm)</label><input id="prY" type="number" step="0.1" wire:model="printer.offset_y_mm" class="field"></div>
                <div><label class="lbl" for="prS">Skala</label><input id="prS" type="number" step="0.001" wire:model="printer.skala" class="field">@error('printer.skala')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2 lg:col-span-5"><button class="btn-primary btn-sm">Simpan profil</button></div>
            </form>
        @endif
        <div class="card p-5 space-y-2">
            @forelse ($semuaPrinter as $p)
                <div class="flex flex-wrap items-center gap-3 border-b border-line py-2">
                    <span class="font-semibold flex-1">{{ $p->nama }}</span>
                    <span class="text-[14px] text-muted">X {{ $p->offset_x_mm }} mm · Y {{ $p->offset_y_mm }} mm · skala {{ $p->skala }}</span>
                    @if ($boleh)
                        <a href="{{ route('admin.cetak.uji', ['printer_id' => $p->id]) }}" target="_blank" class="underline text-[14px] min-h-[44px] inline-flex items-center">Halaman uji</a>
                        <button wire:click="ubahPrinter({{ $p->id }})" class="underline text-[14px] min-h-[44px]">Ubah</button>
                    @endif
                </div>
            @empty
                <p class="text-muted">Belum ada profil printer. Tanpa profil, cetak memakai posisi asli tanpa geser.</p>
            @endforelse
        </div>
    @endif

    @if ($tab === 'sk')
        @if ($boleh)
            <form wire:submit="simpanSk" class="card p-5 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="sm:col-span-2 lg:col-span-4">
                    <h2 class="font-head font-bold text-[18px]">Unggah dokumen SK</h2>
                    <p class="text-[14px] text-muted">Arsip PDF SK yudisium, SK lulusan, SK wisuda, dan lainnya. Berkas disimpan privat dan hanya bisa dibuka petugas yang boleh melihat data master.</p>
                </div>
                <div><label class="lbl" for="skJenis">Jenis SK</label>
                    <select id="skJenis" wire:model="sk.jenis" class="field">@foreach (\App\Models\DokumenSk::JENIS as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select></div>
                <div><label class="lbl" for="skGel">Gelombang</label>
                    <select id="skGel" wire:model="sk.gelombang_id" class="field"><option value="">— tidak terkait gelombang —</option>@foreach ($gelombang as $g)<option value="{{ $g->id }}">{{ $g->label() }}</option>@endforeach</select></div>
                <div><label class="lbl" for="skNomor">Nomor SK</label><input id="skNomor" wire:model="sk.nomor" class="field" placeholder="HK.02.03/F.XXX/3834/2026">@error('sk.nomor')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div><label class="lbl" for="skTgl">Tanggal SK</label><input id="skTgl" type="date" wire:model="sk.tanggal" class="field">@error('sk.tanggal')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="lbl" for="skPerihal">Tentang</label><input id="skPerihal" wire:model="sk.perihal" class="field" placeholder="Penetapan Lulusan Tahap II ...">@error('sk.perihal')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="lbl" for="skBerkas">Berkas PDF (maks. 12 MB)</label><input id="skBerkas" type="file" wire:model="berkasSk" accept="application/pdf" class="field py-2.5">
                    <p wire:loading wire:target="berkasSk" class="text-[14px] text-muted mt-1">Mengunggah…</p>@error('berkasSk')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2 lg:col-span-4"><button class="btn-primary btn-sm" wire:loading.attr="disabled" wire:target="berkasSk,simpanSk">Simpan dokumen</button></div>
            </form>
        @endif
        <div class="card p-5 relative overflow-x-auto">
            <table class="tbl min-w-[860px]">
                <thead><tr><th>Jenis</th><th>Nomor &amp; tentang</th><th>Tanggal</th><th>Gelombang</th><th>Berkas</th><th></th></tr></thead>
                <tbody>
                @forelse ($dokumenSk as $d)
                    <tr wire:key="sk{{ $d->id }}">
                        <td class="whitespace-nowrap">{{ $d->jenisLabel() }}</td>
                        <td><span class="font-semibold">{{ $d->nomor }}</span><br><span class="text-[14px] text-muted">{{ $d->perihal }}</span></td>
                        <td class="whitespace-nowrap">{{ Tanggal::indo($d->tanggal) }}</td>
                        <td class="whitespace-nowrap">{{ $d->gelombang?->label() ?? '–' }}</td>
                        <td><a href="{{ route('admin.dokumen-sk', $d) }}" target="_blank" class="underline inline-flex min-h-[44px] items-center">Buka PDF</a><br><span class="text-[13px] text-muted">{{ number_format($d->ukuran / 1048576, 1, ',', '.') }} MB · diunggah {{ $d->pengunggah?->name ?? '–' }}</span></td>
                        <td>@if ($boleh)<button type="button" wire:click="hapusSk({{ $d->id }})" wire:confirm="Hapus dokumen SK {{ $d->nomor }}? Berkasnya ikut terhapus." class="underline text-[14px] min-h-[44px]">Hapus</button>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted">Belum ada dokumen SK.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
