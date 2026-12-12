@php use App\Support\Tanggal; @endphp
<html>
<head>
<style>
    body { font-family: dejavusans; font-size: 9.5pt; color: #111; }
    h1 { font-size: 14pt; margin: 0; }
    .muted { color: #555; }
    table.data { width: 100%; border-collapse: collapse; margin-top: 3mm; }
    table.data th, table.data td { border: 0.3mm solid #777; padding: 1.1mm 2mm; vertical-align: middle; }
    table.data th { background: #EDEDED; font-weight: bold; text-align: left; }
    .kotak { border: 0.3mm solid #777; padding: 2.5mm; }
</style>
</head>
<body>
<table width="100%" style="border-bottom: 0.6mm solid #08867A; padding-bottom: 2mm;">
    <tr>
        <td width="38mm"><img src="{{ public_path('img/kemenkes-poltekkes.png') }}" style="width: 36mm;"></td>
        <td>
            <h1>Lembar Verifikasi Draft Ijazah</h1>
            <div class="muted">PANADA · Politeknik Kesehatan Kemenkes Manado</div>
            <div>Kode verifikasi: <b style="font-size: 12pt;">{{ $v->kode_verifikasi }}</b></div>
        </td>
        <td width="32mm" align="right"><img src="{{ \App\Support\Qr::dataUri($url, 240) }}" width="24mm" height="24mm" alt="QR"></td>
    </tr>
</table>

<table width="100%" style="margin-top: 3mm;">
    <tr>
        <td>
            <b style="font-size: 12pt;">{{ $l->nama }}</b><br>
            NIM {{ $l->nim }} · {{ $l->prodi->nama_singkat }} · Jurusan {{ $l->prodi->jurusan->nama }}<br>
            {{ $l->gelombang->nama }} {{ $l->gelombang->nomor_sk ? '· SK '.$l->gelombang->nomor_sk : '' }}
        </td>
        <td width="26mm" align="right">
            @if ($l->foto_path)
                <img src="{{ storage_path('app/private/'.$l->foto_path) }}" style="width: 21mm; height: 28mm;">
            @endif
        </td>
    </tr>
</table>

<div style="text-align: center; margin-top: 3mm;">
    <img src="data:image/png;base64,{{ $draftPng }}" style="width: 128mm;">
</div>

<table class="data">
    <tr><th width="28%">Komponen</th><th width="17%">Hasil</th><th>Koreksi</th><th width="30mm">Tanda tangan</th></tr>
    @foreach (\App\Models\VerifikasiLulusan::KOMPONEN as $k => $label)
        <tr>
            <td>{{ $label }}<br><span class="muted">{{ $k === 'nama' ? $l->nama : ($k === 'nim' ? $l->nim : $l->tempat_lahir.', '.Tanggal::indo($l->tanggalLahir())) }}</span></td>
            <td>{{ $v->{$k.'_ok'} ? 'Sesuai' : 'Tidak sesuai' }}</td>
            <td>{{ $v->koreksi[$k]['benar'] ?? '–' }}</td>
            <td align="center"><img src="{{ $ttd($v->{'ttd_'.$k.'_path'}) }}" style="height: 8mm;"></td>
        </tr>
    @endforeach
    @if ($v->nik_status)
        <tr>
            <td>NIK<br><span class="muted">{{ \App\Models\Lulusan::samarkanNik($l->nik) }}</span></td>
            <td>{{ $v->nik_status === 'koreksi' ? 'Tidak sesuai' : ($v->nik_status === 'diisi' ? 'Diisi lulusan' : 'Sesuai') }}</td>
            <td>{{ $v->nik_status === 'koreksi' ? \App\Models\Lulusan::samarkanNik($v->nikUsulan()) : '–' }}</td>
            <td align="center">–</td>
        </tr>
    @endif
    @if (filled($l->judul_tugas_akhir))
        <tr>
            <td>Judul tugas akhir<br><span class="muted">diisi lulusan, dimuat di buku alumni</span></td>
            <td colspan="3"><i>{{ $l->judul_tugas_akhir }}</i></td>
        </tr>
    @endif
</table>

<div class="kotak" style="margin-top: 2.5mm; font-size: 8.5pt;">
    <b>Pernyataan.</b> Saya menyatakan bahwa nama, NIM, serta tempat dan tanggal lahir pada draft ijazah ini telah saya periksa dan sesuai dengan KTP dan ijazah terakhir saya. Apabila di kemudian hari terdapat kesalahan, hal tersebut merupakan kelalaian saya pribadi dan saya siap menanggung segala konsekuensinya.
    <div class="muted" style="margin-top: 1mm;">Disetujui {{ Tanggal::indo($v->pernyataan_at) }} pukul {{ $v->pernyataan_at->format('H.i') }} WITA.</div>
</div>

<table width="100%" style="margin-top: 3mm;">
    <tr>
        <td width="60%" valign="top">
            <b>Kontak aktif</b><br>
            Email: {{ $l->email }} · WhatsApp: {{ $l->no_wa }}
        </td>
        <td valign="top">
            <table width="100%" style="border-collapse: collapse;"><tr><td style="border: 0.3mm solid #777; padding: 2mm; height: 15mm; vertical-align: top;">
                <b>Paraf admin jurusan</b><br>
                <span class="muted">Diperiksa tanggal: ..................</span>
            </td></tr></table>
        </td>
    </tr>
</table>
</body>
</html>
