{{-- Isian tracer (App\Livewire\Concerns\FormTracer). Butuh $form, $bidang, $terkunci, $ket; $periksaNim = periksa NIM saat pindah kolom. --}}
@php
    use App\Support\PilihanTracer;
    $pilihYa = [
        'lanjut_studi' => ['Apakah melanjutkan studi setelah lulus?', null],
        'bekerja' => ['Apakah saat ini sedang bekerja?', 'Usaha sendiri atau praktik mandiri termasuk bekerja.'],
    ];
@endphp
<div class="grid lg:grid-cols-3 gap-5">
    <div>
        <label for="tmNim" class="lbl">NIM</label>
        <input id="tmNim" @if ($periksaNim ?? true) wire:model.blur="form.nim" @else wire:model="form.nim" @endif inputmode="numeric" autocomplete="off" maxlength="24" class="field">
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
<p class="text-[14px] text-muted">{{ $ket }}</p>

<div class="grid lg:grid-cols-2 gap-5">
    @foreach ($pilihYa as $k => [$tanya, $bantu])
        <fieldset>
            <legend class="lbl">{{ $tanya }}</legend>
            <div class="grid grid-cols-2 gap-2">
                @foreach (['ya' => 'Ya', 'tidak' => 'Tidak'] as $v => $label)
                    <label class="opt"><input type="radio" name="{{ $k }}" value="{{ $v }}" wire:model.live="form.{{ $k }}" class="w-5 h-5 accent-teal">{{ $label }}</label>
                @endforeach
            </div>
            @if ($bantu)<p class="text-[14px] text-muted mt-1">{{ $bantu }}</p>@endif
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
