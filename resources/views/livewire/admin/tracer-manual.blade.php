@php
    use App\Support\PilihanTracer;
    $pilihYa = [
        'lanjut_studi' => ['Apakah melanjutkan studi setelah lulus?', null],
        'bekerja' => ['Apakah saat ini sedang bekerja?', 'Usaha sendiri atau praktik mandiri termasuk bekerja.'],
    ];
    $perluKirim = $daftar->reject(fn ($m) => $portal->has('n'.$m->nim))->count();
@endphp
<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <a href="{{ route('admin.tracer') }}" wire:navigate class="inline-flex items-center min-h-[44px] text-[14px] font-semibold text-teal-ink hover:underline">Kembali ke Tracer Study</a>
        <h1 class="h2">Isi tracer manual lulusan {{ $tahun }}</h1>
        <p class="text-body mt-1 max-w-[820px]">Untuk alumni yang belum mengisi di SI-Poltekkes. Isi hanya jawaban yang benar-benar diterima dari alumni, jangan menebak.</p>
    </div>

    <div class="max-w-[260px]">
        <label for="tmTahun" class="lbl">Tahun lulus</label>
        <select id="tmTahun" wire:model.live="tahun" class="field">@foreach ($semuaTahun as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select>
    </div>

    @if (session('pesan'))<p class="ok" role="status">✓ {{ session('pesan') }}</p>@endif

    <form wire:submit="simpan" id="tmForm" class="card p-5 sm:p-6 space-y-6 scroll-mt-24">
            <h2 class="font-head font-extrabold text-[20px]">{{ $ubahId ? 'Ubah isian' : 'Isian baru' }}</h2>
            <div class="grid lg:grid-cols-3 gap-5">
                <div>
                    <label for="tmNim" class="lbl">NIM</label>
                    <input id="tmNim" wire:model.blur="form.nim" inputmode="numeric" autocomplete="off" maxlength="24" class="field">
                    @error('form.nim')<p class="err mt-2" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tmNama" class="lbl">Nama lengkap</label>
                    <input id="tmNama" wire:model="form.nama" autocomplete="off" maxlength="255" class="field" @readonly($terkunci)>
                    @error('form.nama')<p class="err mt-2">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tmProdi" class="lbl">Program studi</label>
                    <select id="tmProdi" wire:model="form.kode_prodi" class="field" @disabled($terkunci)><option value="">Pilih…</option>@foreach (PilihanTracer::PRODI as $k => $o)<option value="{{ $k }}">{{ $o }}</option>@endforeach</select>
                    @error('form.kode_prodi')<p class="err mt-2">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="text-[14px] text-muted">{{ $terkunci ? 'Nama, program studi, dan tahun lulus diambil dari data lulusan PANADA.' : 'NIM dan program studi harus sama dengan PD-DIKTI. Setelah NIM diketik, PANADA memeriksa apakah alumni ini sudah mengisi sendiri.' }}</p>

            <div class="grid lg:grid-cols-2 gap-5">
                @foreach ($pilihYa as $k => [$tanya, $ket])
                    <fieldset>
                        <legend class="lbl">{{ $tanya }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['ya' => 'Ya', 'tidak' => 'Tidak'] as $v => $label)
                                <label class="opt"><input type="radio" name="{{ $k }}" value="{{ $v }}" wire:model.live="form.{{ $k }}" class="w-5 h-5 accent-teal">{{ $label }}</label>
                            @endforeach
                        </div>
                        @if ($ket)<p class="text-[14px] text-muted mt-1">{{ $ket }}</p>@endif
                        @error("form.$k")<p class="err mt-2">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach
            </div>

            @if ($form['bekerja'] === 'tidak')
                <div wire:key="tidak">
                    <label for="tmAlasan" class="lbl">Alasan tidak bekerja</label>
                    <input id="tmAlasan" wire:model="form.alasan_tidak_bekerja" maxlength="255" class="field" aria-describedby="tmAlasanKet">
                    <p id="tmAlasanKet" class="text-[14px] text-muted mt-1">Tulis singkat sesuai jawaban alumni, misalnya: STR belum terbit.</p>
                    @error('form.alasan_tidak_bekerja')<p class="err mt-2">{{ $message }}</p>@enderror
                </div>
            @elseif ($form['bekerja'] === 'ya')
                <div wire:key="ya" class="grid lg:grid-cols-2 gap-5">
                    <div>
                        <label for="tmJenis" class="lbl">Jenis tempat kerja</label>
                        <select id="tmJenis" wire:model.live="form.jenis_tempat_kerja" class="field" aria-describedby="tmJenisKet"><option value="">Pilih…</option>@foreach (PilihanTracer::JENIS as $o)<option value="{{ $o }}">{{ $o }}</option>@endforeach</select>
                        <p id="tmJenisKet" class="text-[14px] text-muted mt-1">Usaha sendiri atau praktik mandiri: pilih Swasta.</p>
                        @error('form.jenis_tempat_kerja')<p class="err mt-2">{{ $message }}</p>@enderror
                    </div>
                    @if ($form['jenis_tempat_kerja'] === PilihanTracer::LUAR_NEGERI)
                        <div wire:key="negara">
                            <label for="tmNegara" class="lbl">Negara tempat bekerja</label>
                            <select id="tmNegara" wire:model="form.negara" class="field"><option value="">Pilih…</option>@foreach (PilihanTracer::NEGARA as $o)<option value="{{ $o }}">{{ $o }}</option>@endforeach</select>
                            @error('form.negara')<p class="err mt-2">{{ $message }}</p>@enderror
                        </div>
                    @else
                        <div wire:key="provinsi">
                            <label for="tmProv" class="lbl">Provinsi tempat bekerja</label>
                            <select id="tmProv" wire:model="form.provinsi" class="field"><option value="">Pilih…</option>@foreach (PilihanTracer::PROVINSI as $o)<option value="{{ $o }}">{{ $o }}</option>@endforeach</select>
                            @error('form.provinsi')<p class="err mt-2">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    <fieldset>
                        <legend class="lbl">Apakah pekerjaannya sesuai profesi?</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['ya' => 'Ya', 'tidak' => 'Tidak'] as $v => $label)
                                <label class="opt"><input type="radio" name="sesuai_profesi" value="{{ $v }}" wire:model.live="form.sesuai_profesi" class="w-5 h-5 accent-teal">{{ $label }}</label>
                            @endforeach
                        </div>
                        @error('form.sesuai_profesi')<p class="err mt-2">{{ $message }}</p>@enderror
                    </fieldset>
                    <div>
                        <label for="tmBidang" class="lbl">Bidang pekerjaan</label>
                        <select id="tmBidang" wire:key="bidang-{{ $form['sesuai_profesi'] }}" wire:model="form.bidang" class="field" @disabled(! $bidang)><option value="">{{ $bidang ? 'Pilih…' : 'Jawab "sesuai profesi" dulu' }}</option>@foreach ($bidang as $o)<option value="{{ $o }}">{{ $o }}</option>@endforeach</select>
                        @error('form.bidang')<p class="err mt-2">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tmJabatan" class="lbl">Jabatan atau posisi</label>
                        <input id="tmJabatan" wire:model="form.jabatan" maxlength="255" class="field">
                        @error('form.jabatan')<p class="err mt-2">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tmInstansi" class="lbl">Nama instansi tempat bekerja</label>
                        <input id="tmInstansi" wire:model="form.instansi" maxlength="255" class="field">
                        @error('form.instansi')<p class="err mt-2">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tmTgl" class="lbl">Tanggal mulai pekerjaan pertama setelah lulus</label>
                        <input id="tmTgl" type="date" min="2000-01-01" max="{{ now()->toDateString() }}" wire:model="form.tgl_kerja_pertama" class="field" aria-describedby="tmTglKet">
                        <p id="tmTglKet" class="text-[14px] text-muted mt-1">Pekerjaan pertama, walaupun sudah pindah kerja. Bila bekerja sejak sebelum lulus, isi tanggal mulainya. Bila lupa tanggalnya, isi tanggal 1.</p>
                        @error('form.tgl_kerja_pertama')<p class="err mt-2">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tmStatus" class="lbl">Status kepegawaian</label>
                        <select id="tmStatus" wire:model="form.status_kepegawaian" class="field"><option value="">Pilih…</option>@foreach (PilihanTracer::KEPEGAWAIAN as $o)<option value="{{ $o }}">{{ $o }}</option>@endforeach</select>
                        @error('form.status_kepegawaian')<p class="err mt-2">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap gap-3">
                <button class="btn-primary" wire:loading.attr="disabled" wire:target="simpan">Simpan jawaban</button>
                <button type="button" wire:click="batal" class="btn-outline">{{ $ubahId ? 'Batal mengubah' : 'Kosongkan' }}</button>
            </div>
    </form>

    <section class="card p-5 space-y-4" aria-labelledby="tmDaftar">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-[1_1_300px]">
                <h2 id="tmDaftar" class="font-head font-extrabold text-[18px]">Sudah diisikan: {{ $daftar->count() }} alumni lulusan {{ $tahun }}</h2>
                <p class="text-[14px] text-muted">Unduhan memakai templat resmi SI-Poltekkes. Sebelum dikirim, lengkapi nomor WhatsApp petugas di lembar "Mulai di Sini".</p>
            </div>
            @if ($perluKirim)
                <button type="button" wire:click="unduh" wire:loading.attr="disabled" wire:target="unduh" class="btn-primary min-h-[44px]"><span wire:loading.remove wire:target="unduh">Unduh templat terisi ({{ $perluKirim }})</span><span wire:loading wire:target="unduh">Menyiapkan…</span></button>
            @endif
        </div>
        @error('unduh')<p class="err" role="alert">{{ $message }}</p>@enderror
        @if ($daftar->isEmpty())
            <p class="text-muted">Belum ada isian manual untuk lulusan {{ $tahun }}.</p>
        @else
            <div class="relative overflow-x-auto">
                <table class="tbl min-w-[860px]">
                    <thead><tr><th>Nama</th><th>Program studi</th><th>Jawaban</th><th>Diisi oleh</th><th class="no-sort">Tindakan</th></tr></thead>
                    <tbody>
                        @foreach ($daftar as $m)
                            <tr wire:key="m{{ $m->id }}">
                                <td><span class="font-semibold">{{ $m->nama }}</span><br><span class="text-[13px] text-muted">{{ $m->nim }}</span>
                                    @if ($portal->has('n'.$m->nim))<br><span class="pill bg-teal-soft text-teal-ink">Sudah mengisi sendiri, tidak ikut diunduh</span>@endif</td>
                                <td>{{ PilihanTracer::PRODI[$m->kode_prodi] ?? $m->kode_prodi }}</td>
                                <td>{{ $m->bekerja ? $m->jabatan.', '.$m->instansi : 'Tidak bekerja: '.$m->alasan_tidak_bekerja }}@if ($m->lanjut_studi)<br><span class="text-[13px] text-muted">Melanjutkan studi</span>@endif</td>
                                <td>{{ $m->petugas?->name ?? '–' }}<br><span class="text-[13px] text-muted">{{ $m->updated_at->format('d/m/Y H.i') }}</span></td>
                                <td class="whitespace-nowrap">
                                    <button type="button" wire:click="ubah({{ $m->id }})" x-on:click="document.getElementById('tmForm').scrollIntoView()" class="btn-outline min-h-[44px]">Ubah<span class="sr-only"> {{ $m->nama }}</span></button>
                                    <button type="button" wire:click="hapus({{ $m->id }})" wire:confirm="Hapus isian manual {{ $m->nama }}?" class="btn-outline min-h-[44px]">Hapus<span class="sr-only"> {{ $m->nama }}</span></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
