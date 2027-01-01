@php use App\Support\Tanggal; use App\Enums\TahapIjazah; @endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 space-y-5">
    <div class="flex flex-wrap items-center gap-4">
        <div class="w-[72px] aspect-[3/4] rounded-xl bg-teal-soft text-teal-ink flex items-center justify-center overflow-hidden shrink-0 font-serif font-bold text-[22px]">
            @if ($l->foto_path)
                <img src="{{ route('admin.berkas', [$l, 'foto']) }}" alt="Pas foto {{ $l->nama }}" class="w-full h-full object-cover">
            @else
                {{ \Illuminate\Support\Str::initials($l->nama) }}
            @endif
        </div>
        <div class="flex-1 min-w-[220px]">
            <p class="text-[14px] text-muted">{{ $l->prodi->nama_singkat }} · Jurusan {{ $l->prodi->jurusan->nama }} · {{ $l->gelombang->label() }}</p>
            <h1 class="font-serif font-bold text-[30px] sm:text-[34px] leading-tight">{{ $l->nama }}</h1>
            <p class="text-body">NIM {{ $l->nim }}</p>
        </div>
        <span class="pill bg-navy text-white text-[14px]">{{ $l->tahap->label() }}</span>
    </div>

    @if ($l->catatan_impor)
        <div class="card p-4 border-warn-line bg-warn-bg text-warn-ink">
            <p class="font-semibold">Catatan dari impor (perlu dikonfirmasi):</p>
            <ul class="list-disc pl-5 text-[15px]">@foreach ($l->catatan_impor as $c) <li>{{ $c }}</li> @endforeach</ul>
        </div>
    @endif

    <div class="grid lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] gap-5 items-start">
        <div class="space-y-5">
            {{-- Hasil verifikasi lulusan --}}
            <section data-panduan="draft-hasil" class="card p-5 space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="font-head font-bold text-[18px] flex-1">Verifikasi lulusan</h2>
                    @if ($v)
                        <span class="pill bg-cream">{{ $v->kode_verifikasi }}</span>
                        <a href="{{ route('admin.lembar', $l) }}" target="_blank" class="btn-outline btn-sm">Lembar PDF</a>
                    @endif
                </div>
                @if (! $v)
                    <p class="text-muted">Lulusan belum mengirim verifikasi. Draft dibuka {{ $l->tampilanDraft()->count() }} dari {{ $l->kuota_draft }} kali.</p>
                @else
                    <p class="text-[14px] text-muted">Dikirim {{ Tanggal::indo($v->created_at) }} {{ $v->created_at->format('H.i') }} · email {{ $l->email }} · WA {{ $l->no_wa }}</p>
                    <div class="grid sm:grid-cols-3 gap-3">
                        @foreach (\App\Models\VerifikasiLulusan::KOMPONEN as $k => $label)
                            <div @class(['rounded-xl border p-3 space-y-2', 'border-line' => $v->{$k.'_ok'}, 'border-warn-line bg-warn-bg text-warn-ink' => ! $v->{$k.'_ok'}])>
                                <p class="text-[13px] text-muted">{{ $label }}</p>
                                <p class="font-semibold">{{ $v->{$k.'_ok'} ? 'Sesuai' : 'Tidak sesuai' }}</p>
                                @unless ($v->{$k.'_ok'})
                                    <p class="text-[14px]">Seharusnya: <strong>{{ $v->koreksi[$k]['benar'] ?? '' }}</strong></p>
                                    <a class="underline text-[14px]" target="_blank" href="{{ route('admin.berkas', [$l, 'bukti', $k]) }}">Lihat bukti</a>
                                @endunless
                                <img src="{{ route('admin.berkas', [$l, 'ttd', $k]) }}" alt="Tanda tangan {{ $label }}" class="h-14 w-full object-contain bg-white rounded-lg border border-line">
                            </div>
                        @endforeach
                    </div>
                    @if ($v->nik_status)
                        <div @class(['rounded-xl border p-3 space-y-1', 'border-line' => $v->nik_status !== 'koreksi', 'border-warn-line bg-warn-bg text-warn-ink' => $v->nik_status === 'koreksi'])>
                            <p class="text-[13px] text-muted">NIK · tercatat {{ \App\Models\Lulusan::samarkanNik($l->nik) }}</p>
                            <p class="font-semibold">{{ $v->labelNik() }}</p>
                            @if ($v->nik_status === 'koreksi')
                                <p class="text-[14px]">NIK usulan: <strong class="tracking-wide">{{ $v->nikUsulan() }}</strong> · <a class="underline" target="_blank" href="{{ route('admin.berkas', [$l, 'bukti', 'nik']) }}">Lihat foto KTP</a></p>
                                @if ($v->nikUsulan() !== $l->nik)
                                    <button wire:click="terapkanNik" wire:confirm="Ganti NIK {{ $l->nama }} dengan NIK usulan setelah dicocokkan dengan foto KTP?" class="btn-outline btn-sm">Terapkan NIK usulan</button>
                                @else
                                    <p class="text-[14px]">✓ NIK usulan sudah diterapkan.</p>
                                @endif
                            @endif
                        </div>
                    @endif
                @endif

                @if ($l->tahap === TahapIjazah::DikirimLulusan)
                    <div class="border-t border-line pt-4 space-y-3">
                        @if ($v?->lembar_diterima_at)
                            <p class="ok">✓ Lembar verifikasi cetak diterima {{ Tanggal::indo($v->lembar_diterima_at) }} {{ $v->lembar_diterima_at->format('H.i') }} oleh {{ $v->penerimaLembar?->name }}.</p>
                        @else
                            <div class="rounded-xl bg-warn-bg text-warn-ink px-4 py-3 space-y-2">
                                <p class="font-semibold">Lembar verifikasi cetak belum diterima.</p>
                                <p class="text-[14px]">Lulusan wajib mencetak lembar verifikasi (kode <strong>{{ $v?->kode_verifikasi }}</strong>) dan menyerahkannya ke admin jurusan. Cocokkan kode/QR di lembar dengan data ini, lalu tandai.</p>
                                <button data-panduan="draft-lembar" wire:click="terimaLembar" wire:confirm="Lembar cetak dengan kode {{ $v?->kode_verifikasi }} sudah Anda terima dan cocok?" class="btn-primary btn-sm">Tandai lembar cetak sudah diterima</button>
                            </div>
                        @endif
                        <label for="catatanKeputusan" class="lbl">Catatan (wajib bila dikembalikan)</label>
                        <textarea id="catatanKeputusan" wire:model="catatanKeputusan" rows="2" class="field py-3"></textarea>
                        @error('catatanKeputusan') <p class="err">{{ $message }}</p> @enderror
                        <div data-panduan="draft-putusan" class="flex flex-wrap gap-2.5">
                            <button wire:click="setujui" wire:confirm="Setujui verifikasi {{ $l->nama }}?" class="btn-primary" @disabled(! $v?->lembar_diterima_at) title="{{ $v?->lembar_diterima_at ? '' : 'Tandai lembar cetak diterima dulu' }}">Setujui</button>
                            <button wire:click="kembalikan" class="btn-warn">Kembalikan untuk perbaikan</button>
                        </div>
                        @if ($v && ! $v->semuaSesuai())
                            <p class="text-[14px] text-muted">Ada koreksi dari lulusan. Perbaiki data di kartu "Data lulusan" setelah mencocokkan dengan KTP, lalu setujui.</p>
                        @endif
                    </div>
                @endif

                @if ($l->keputusanJurusan->isNotEmpty())
                    <div class="border-t border-line pt-3 text-[14px] space-y-1">
                        @foreach ($l->keputusanJurusan as $k)
                            <p><strong>{{ $k->keputusan === 'setuju' ? 'Disetujui' : 'Dikembalikan' }}</strong> oleh {{ $k->user->name }}, {{ Tanggal::indo($k->created_at) }}{{ $k->catatan ? ' — '.$k->catatan : '' }}</p>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Data lulusan --}}
            <section data-panduan="draft-koreksi" class="card p-5 space-y-3">
                <div class="flex items-center gap-3">
                    <h2 class="font-head font-bold text-[18px] flex-1">Data lulusan</h2>
                    @unless ($ubahData)
                        <button wire:click="$set('ubahData', true)" class="btn-outline btn-sm">Koreksi data</button>
                    @endunless
                </div>
                @if (! $ubahData)
                    <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-[15px]">
                        <div><dt class="text-muted text-[13px]">Tempat, tanggal lahir</dt><dd>{{ $l->tempat_lahir ?: '—' }}, {{ Tanggal::indo($l->tanggalLahir()) }}</dd></div>
                        <div><dt class="text-muted text-[13px]">NIK</dt><dd>{{ $l->nik ? '•••• •••• •••• '.substr($l->nik, -4) : 'Belum valid' }}</dd></div>
                        <div><dt class="text-muted text-[13px]">Jenis kelamin · Agama</dt><dd>{{ $l->jk === 'L' ? 'Laki-laki' : ($l->jk === 'P' ? 'Perempuan' : '—') }} · {{ $l->agama ?? '—' }}</dd></div>
                        <div><dt class="text-muted text-[13px]">IPK · Predikat</dt><dd>{{ $l->ipk ?? '—' }} · {{ $l->predikat ?? '—' }}</dd></div>
                        <div><dt class="text-muted text-[13px]">Tanggal lulus</dt><dd>{{ Tanggal::indo($l->gelombang->tanggal_lulus) }}</dd></div>
                        <div><dt class="text-muted text-[13px]">Sisa tampilan draft</dt><dd>{{ $sisaKuota }} dari {{ $l->kuota_draft }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-muted text-[13px]">Judul tugas akhir (buku alumni)</dt><dd>{{ $l->judul_tugas_akhir ?: 'Belum diisi lulusan' }}</dd></div>
                    </dl>
                @else
                    <form wire:submit="simpanData" class="grid sm:grid-cols-2 gap-3">
                        <p class="sm:col-span-2 text-[14px] text-muted">Cocokkan dengan KTP/lembar verifikasi. Setiap perubahan tercatat di riwayat: nilai lama → baru, siapa, dan kapan.</p>
                        <div class="sm:col-span-2"><label class="lbl" for="dNama">Nama lengkap (sesuai KTP)</label><input id="dNama" wire:model="data.nama" class="field">@error('data.nama')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                        <div class="sm:col-span-2"><label class="lbl" for="dNim">NIM</label><input id="dNim" wire:model="data.nim" inputmode="numeric" class="field">@error('data.nim')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                        <div><label class="lbl" for="dTempat">Tempat lahir</label><input id="dTempat" wire:model="data.tempat_lahir" class="field">@error('data.tempat_lahir')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                        <div><label class="lbl" for="dTgl">Tanggal lahir</label><input id="dTgl" type="date" wire:model="data.tanggal_lahir" class="field">@error('data.tanggal_lahir')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                        <div><label class="lbl" for="dNik">NIK baru (kosongkan bila tidak diubah)</label><input id="dNik" wire:model="data.nik" inputmode="numeric" class="field" autocomplete="off">@error('data.nik')<p class="err mt-1">{{ $message }}</p>@enderror</div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="lbl" for="dJk">JK</label><select id="dJk" wire:model="data.jk" class="field"><option value="">—</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
                            <div><label class="lbl" for="dAg">Agama</label><select id="dAg" wire:model="data.agama" class="field"><option value="">—</option>@foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'] as $a)<option>{{ $a }}</option>@endforeach</select></div>
                            <div class="sm:col-span-2"><label class="lbl" for="dJudul">Judul tugas akhir</label><textarea id="dJudul" wire:model="data.judul_tugas_akhir" rows="2" maxlength="500" class="field py-3"></textarea>@error('data.judul_tugas_akhir') <p class="err">{{ $message }}</p> @enderror</div>
                        </div>
                        <div class="sm:col-span-2 flex gap-2.5"><button class="btn-primary btn-sm">Simpan koreksi</button><button type="button" wire:click="$set('ubahData', false)" class="btn-outline btn-sm">Batal</button></div>
                    </form>
                @endif
            </section>

            {{-- Riwayat --}}
            @if ($l->riwayatOrganisasi->isNotEmpty())
                <section class="card p-5">
                    <h2 class="font-head font-bold text-[18px]">Riwayat organisasi</h2>
                    <p class="text-[13px] text-muted mb-2">Dari BRUDEL, diperbarui {{ Tanggal::indo($l->riwayatOrganisasi->max('updated_at')) }}.</p>
                    <ul>
                        @foreach ($l->riwayatOrganisasi as $r)
                            <li class="border-t border-line py-2 text-[15px]">
                                <span class="font-semibold">{{ $r->organisasi }}</span> · {{ $r->peran }}
                                <span class="block text-[13px] text-muted">{{ implode(' · ', array_filter([$r->kategori, $r->divisi, $r->periode ? 'periode '.$r->periode : null, $r->masa()])) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="card p-5">
                <h2 class="font-head font-bold text-[18px] mb-3">Riwayat proses</h2>
                <ol class="space-y-3 border-l-2 border-line pl-4">
                    @foreach ($riwayat->reverse() as $r)
                        <li>
                            <p class="font-semibold">{{ $r->kejadian }}</p>
                            <p class="text-[13px] text-muted">{{ Tanggal::indo($r->terjadi_at) }} {{ $r->terjadi_at->format('H.i') }} · {{ $r->oleh_nama ?? $r->oleh_tipe }} ({{ ['user' => 'petugas', 'lulusan' => 'lulusan', 'sistem' => 'sistem'][$r->oleh_tipe] ?? $r->oleh_tipe }})</p>
                            @if ($r->data)
                                <p class="text-[14px] text-body break-words">
                                    @foreach ($r->data as $k => $isi)
                                        <span class="mr-2"><span class="text-muted">{{ $k }}:</span> {{ is_array($isi) ? (isset($isi['lama']) ? ($isi['lama'] ?? '—').' → '.($isi['baru'] ?? '—') : json_encode($isi, JSON_UNESCAPED_UNICODE)) : $isi }}</span>
                                    @endforeach
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <div class="space-y-5">
            {{-- Siap cetak --}}
            <section data-panduan="draft-lengkap" class="card p-5 space-y-3">
                <h2 class="font-head font-bold text-[18px]">Kelengkapan cetak</h2>
                @if ($kekurangan === [] && $l->tahap->minimal(TahapIjazah::DisetujuiJurusan))
                    <p class="ok">Lengkap untuk dicetak.</p>
                @else
                    <ul class="space-y-1 text-[15px] text-warn-ink">
                        @unless ($l->tahap->minimal(TahapIjazah::DisetujuiJurusan)) <li>• Belum disetujui jurusan</li> @endunless
                        @foreach ($kekurangan as $k) <li>• {{ $k }}</li> @endforeach
                    </ul>
                @endif
                @if ($l->cetak->isNotEmpty())
                    <p class="text-[14px] text-muted">Tercetak {{ $l->cetak->count() }}×, terakhir {{ Tanggal::indo($l->cetak->first()->dicetak_at) }} oleh {{ $l->cetak->first()->user->name }}.</p>
                @endif

                @if ($akademik)
                    <form method="POST" action="{{ route('admin.cetak.satuan', $l) }}" target="_blank" class="space-y-2 border-t border-line pt-3">
                        @csrf
                        @if ($printer->isNotEmpty())
                            <label class="lbl" for="prn">Profil printer</label>
                            <select id="prn" name="printer_id" class="field"><option value="">Tanpa offset</option>@foreach ($printer as $p)<option value="{{ $p->id }}">{{ $p->nama }}</option>@endforeach</select>
                        @endif
                        <label class="lbl" for="blanko">Nomor blanko (opsional)</label>
                        <input id="blanko" name="nomor_blanko" class="field">
                        @if ($l->cetak->isNotEmpty())
                            <label class="lbl" for="alasan_ulang">Alasan cetak ulang</label>
                            <select id="alasan_ulang" name="alasan_ulang" class="field" required><option value="">Pilih…</option><option>Blanko rusak</option><option>Salah posisi</option><option>Salah data</option></select>
                        @endif
                        <button class="btn-primary w-full" @disabled($kekurangan !== [] || ! $l->tahap->minimal(TahapIjazah::DisetujuiJurusan))>{{ $l->cetak->isNotEmpty() ? 'Cetak ulang' : 'Cetak ijazah' }} (PDF)</button>
                    </form>
                @endif
            </section>

            {{-- PIN --}}
            <section class="card p-5 space-y-2">
                <h2 class="font-head font-bold text-[18px]">Nomor Ijazah Nasional (PIN)</h2>
                <p class="font-head font-bold text-[17px] tracking-wide break-all">{{ $l->pin ?: 'Belum diisi' }}</p>
                @if (! $l->tahap->minimal(TahapIjazah::Tercetak) || $akademik)
                    <form wire:submit="simpanPin" class="space-y-2">
                        <label class="lbl" for="pin">PIN baru (21 digit)</label>
                        <input id="pin" wire:model="pin" inputmode="numeric" class="field" placeholder="{{ config('panada.kode_pt') }}{{ $l->prodi->kode_prodi }}{{ $l->gelombang->tanggal_lulus->format('Y') }}…">
                        @error('pin') <p class="err">{{ $message }}</p> @enderror
                        <button class="btn-outline btn-sm">Simpan PIN</button>
                    </form>
                @endif
            </section>

            {{-- Ubah tahap --}}
            @if ($akademik)
                <section class="card p-5 space-y-2">
                    <h2 class="font-head font-bold text-[18px]">Ubah tahap</h2>
                    <form wire:submit="ubahTahap" class="space-y-2">
                        <label class="lbl" for="tahapBaru">Tahap</label>
                        <select id="tahapBaru" wire:model="tahapBaru" class="field">
                            <option value="">Pilih…</option>
                            @foreach (\App\Livewire\Admin\LulusanDetail::tahapAdmin() as $t)
                                @continue($t === TahapIjazah::Tercetak)
                                <option value="{{ $t->value }}">{{ $t->label() }}</option>
                            @endforeach
                        </select>
                        <label class="lbl" for="alasanTahap">Keterangan (opsional)</label>
                        <input id="alasanTahap" wire:model="alasanTahap" class="field">
                        @error('tahapBaru') <p class="err">{{ $message }}</p> @enderror
                        <button class="btn-outline btn-sm">Simpan tahap</button>
                    </form>
                    <p class="text-[13px] text-muted">"Diterima" hanya lewat <a href="{{ route('admin.tanda-terima', ['nim' => $l->nim]) }}" class="underline">tanda terima</a>.</p>
                </section>
            @endif

            {{-- Masalah --}}
            <section class="card p-5 space-y-3">
                <h2 class="font-head font-bold text-[18px]">Penanda masalah</h2>
                @foreach ($l->masalah->where('status', 'terbuka') as $m)
                    <div class="rounded-xl border border-warn-line bg-warn-bg text-warn-ink p-3 space-y-2">
                        <p class="font-semibold">{{ $m->kategori }}</p>
                        <p class="text-[14px]">{{ $m->catatan }}</p>
                        <p class="text-[13px]">Dibuka {{ Tanggal::indo($m->created_at) }}{{ $m->pembuka ? ' oleh '.$m->pembuka->name : '' }}{{ $m->penanggungJawab ? ' · PJ '.$m->penanggungJawab->name : '' }}{{ $m->target_selesai ? ' · target '.Tanggal::indo($m->target_selesai) : '' }}</p>
                        <label class="sr-only" for="sel{{ $m->id }}">Catatan penyelesaian</label>
                        <input id="sel{{ $m->id }}" wire:model="catatanSelesai.{{ $m->id }}" class="field min-h-[44px]" placeholder="Catatan penyelesaian">
                        @error('catatanSelesai.'.$m->id) <p class="err">{{ $message }}</p> @enderror
                        <button wire:click="selesaikanMasalah({{ $m->id }})" class="btn-outline btn-sm">Selesaikan</button>
                    </div>
                @endforeach
                @foreach ($l->masalah->where('status', 'selesai') as $m)
                    <p class="text-[14px] text-muted">✓ {{ $m->kategori }} — selesai: {{ $m->catatan_selesai }}</p>
                @endforeach
                <details class="border-t border-line pt-3">
                    <summary class="font-semibold cursor-pointer min-h-[44px] flex items-center">Tandai bermasalah</summary>
                    <form wire:submit="tandaiMasalah" class="space-y-2 mt-2">
                        <label class="lbl" for="mKat">Kategori</label>
                        <select id="mKat" wire:model="masalahBaru.kategori" class="field"><option value="">Pilih…</option>@foreach (\App\Models\MasalahIjazah::KATEGORI as $k)<option>{{ $k }}</option>@endforeach</select>
                        @error('masalahBaru.kategori') <p class="err">{{ $message }}</p> @enderror
                        <label class="lbl" for="mCat">Catatan</label>
                        <textarea id="mCat" wire:model="masalahBaru.catatan" rows="2" class="field py-3"></textarea>
                        @error('masalahBaru.catatan') <p class="err">{{ $message }}</p> @enderror
                        <label class="lbl" for="mPj">Penanggung jawab</label>
                        <select id="mPj" wire:model="masalahBaru.penanggung_jawab_id" class="field"><option value="">—</option>@foreach ($petugasLain as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                        <label class="lbl" for="mTgt">Target selesai</label>
                        <input id="mTgt" type="date" wire:model="masalahBaru.target_selesai" class="field">
                        <button class="btn-warn btn-sm">Tandai bermasalah</button>
                    </form>
                </details>
            </section>

            {{-- Kuota --}}
            <section class="card p-5 space-y-2">
                <h2 class="font-head font-bold text-[18px]">Kuota tampil draft</h2>
                <p class="text-[15px]">Dipakai {{ $l->tampilanDraft()->count() }} dari {{ $l->kuota_draft }}.</p>
                @foreach ($l->resetKuota->where('status', 'diajukan') as $r)
                    <div class="rounded-xl border border-line p-3 text-[14px] space-y-2">
                        <p>Pengajuan dari {{ $r->pengaju?->name }}: {{ $r->alasan }}</p>
                        @if ($bolehKuota)<button wire:click="tambahKuota({{ $r->id }})" class="btn-outline btn-sm">Setujui +1</button>@endif
                    </div>
                @endforeach
                <label class="lbl" for="alasanKuota">Alasan</label>
                <input id="alasanKuota" wire:model="alasanKuota" class="field">
                @error('alasanKuota') <p class="err">{{ $message }}</p> @enderror
                @if ($bolehKuota)
                    <button wire:click="tambahKuota" class="btn-outline btn-sm">Tambah kuota +1</button>
                @else
                    <button wire:click="ajukanReset" class="btn-outline btn-sm">Ajukan reset ke akademik</button>
                @endif
            </section>
        </div>
    </div>
</div>
