<div class="max-w-[1240px] mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-5">
    <div>
        <p class="text-[14px] font-semibold text-teal-ink">Admin Direktorat · Bagian Akademik</p>
        <h1 class="h2">Cetak draft ijazah</h1>
        <p class="text-body mt-1 max-w-[780px]">Cetak draft (bukan ijazah sah) untuk lulusan yang sudah atau belum memverifikasi. Setiap halaman berwatermark NIM dan waktu cetak, dicatat di log, dan tidak mengurangi kuota tampil draft lulusan.</p>
    </div>

    <section class="card p-5 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div><label for="cGel" class="lbl">Gelombang</label>
            <select id="cGel" wire:model.live="gelombangId" class="field">@foreach ($semuaGelombang as $g)<option value="{{ $g->id }}">{{ $g->nama }} · {{ \App\Support\Tanggal::indo($g->tanggal_lulus) }}</option>@endforeach</select></div>
        <div><label for="cProdi" class="lbl">Program studi</label>
            <select id="cProdi" wire:model.live="prodi" class="field"><option value="">Semua</option>@foreach ($semuaProdi as $p)<option value="{{ $p->id }}">{{ $p->nama_singkat }}</option>@endforeach</select></div>
        <div><label for="cStatus" class="lbl">Status verifikasi</label>
            <select id="cStatus" wire:model.live="status" class="field">@foreach (\App\Livewire\Admin\CetakDraft::STATUS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
        <div><label for="cCari" class="lbl">Cari nama atau NIM</label><input id="cCari" wire:model.live.debounce.300ms="cari" class="field"></div>
    </section>

    <form method="POST" action="{{ route('admin.cetak-draft.pdf') }}" target="_blank" wire:key="f{{ $gelombangId }}-{{ $prodi }}-{{ $status }}-{{ md5($cari) }}"
          x-data="{ n: 0, hitung() { this.n = $el.querySelectorAll('input[name=\'ids[]\']:checked').length } }" x-on:change="hitung()" class="space-y-3">
        @csrf
        <div class="flex flex-wrap items-center gap-3">
            <p class="flex-1 text-[15px]">{{ $daftar->count() }} lulusan · <span x-text="n"></span> dipilih</p>
            @error('ids') <p class="err">{{ $message }}</p> @enderror
            <button class="btn-primary" :disabled="n === 0">Cetak draft terpilih (PDF)</button>
        </div>
        <div class="card overflow-x-auto">
            <table class="tbl min-w-[860px]">
                <thead><tr>
                    <th class="w-12"><label class="sr-only" for="semua">Pilih semua</label>
                        <input id="semua" type="checkbox" class="w-5 h-5 accent-teal" x-on:change="$el.closest('table').querySelectorAll('input[name=\'ids[]\']').forEach(c => c.checked = $event.target.checked)"></th>
                    <th class="w-12">No</th><th>Nama</th><th>NIM</th><th>Program studi</th><th>Tahap</th>
                </tr></thead>
                <tbody>
                    @forelse ($daftar as $l)
                        <tr wire:key="d{{ $l->id }}">
                            <td><label class="sr-only" for="c{{ $l->id }}">Pilih {{ $l->nama }}</label><input id="c{{ $l->id }}" type="checkbox" name="ids[]" value="{{ $l->id }}" class="w-5 h-5 accent-teal"></td>
                            <td>{{ $loop->iteration }}</td>
                            <td class="font-semibold">{{ $l->nama }}</td>
                            <td>{{ $l->nim }}</td>
                            <td>{{ $l->prodi->nama_singkat }}</td>
                            <td><span @class(['pill', 'bg-teal-soft text-teal-ink' => $l->tahap->value >= \App\Enums\TahapIjazah::DikirimLulusan->value, 'bg-warn-bg text-warn-ink' => $l->tahap->value < \App\Enums\TahapIjazah::DikirimLulusan->value])>{{ $l->tahap->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">Tidak ada lulusan pada pilihan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-[13px] text-muted">Maksimal {{ \App\Services\CetakDraftPdf::MAKS }} draft sekali cetak. Lulusan yang datanya belum lengkap dilewati.</p>
    </form>
</div>
