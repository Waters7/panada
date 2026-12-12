@php use App\Services\TandaTerimaService; @endphp
<html>
<head>
<style>
    body { font-family: dejavusans; font-size: 10pt; color: #111; }
    h1 { font-size: 15pt; margin: 0; }
    .muted { color: #555; }
    table.data { width: 100%; border-collapse: collapse; margin-top: 4mm; }
    table.data th, table.data td { border: 0.3mm solid #777; padding: 2mm 2.5mm; vertical-align: top; text-align: left; }
    table.data th { background: #EDEDED; width: 38%; }
    .kotak { border: 0.3mm solid #777; padding: 3mm; }
</style>
</head>
<body>
<table width="100%" style="border-bottom: 0.6mm solid #08867A; padding-bottom: 2mm;">
    <tr>
        <td width="38mm"><img src="{{ public_path('img/kemenkes-poltekkes.png') }}" style="width: 36mm;"></td>
        <td>
            <h1>Tanda Terima Ijazah</h1>
            <div class="muted">PANADA · Politeknik Kesehatan Kemenkes Manado</div>
            <div>Kode tanda terima: <b style="font-size: 12pt;">{{ $tt->kode_qr }}</b></div>
        </td>
        <td width="32mm" align="right"><img src="{{ \App\Support\Qr::dataUri($url, 240) }}" width="28mm" height="28mm" alt="QR"></td>
    </tr>
</table>

<table class="data">
    <tr><th>Nama</th><td><b>{{ $l->nama }}</b></td></tr>
    <tr><th>NIM</th><td>{{ $l->nim }}</td></tr>
    <tr><th>Program studi</th><td>{{ $l->prodi->nama_resmi ?? $l->prodi->nama_singkat }} · Jurusan {{ $l->prodi->jurusan->nama }}</td></tr>
    <tr><th>Nomor Ijazah Nasional (PIN)</th><td>{{ $l->pin ?: '–' }}</td></tr>
    <tr><th>Nomor blanko</th><td>{{ $tt->cetak?->nomor_blanko ?: '–' }}</td></tr>
    <tr><th>Tanggal dan jam diterima</th><td><b>{{ TandaTerimaService::waktu($tt->diterima_at) }} WITA</b>
        @if ($tt->alasan_koreksi_tanggal)<br><span class="muted">Dicatat menyusul: {{ $tt->alasan_koreksi_tanggal }}</span>@endif</td></tr>
    <tr><th>Cara penyerahan</th><td>{{ $tt->caraLabel() }}@if ($tt->acara_wisuda) · {{ $tt->acara_wisuda }}@endif</td></tr>
    <tr><th>Diterima oleh</th><td>
        @if ($tt->penerima === 'wakil')
            Wakil: {{ $tt->nama_wakil }} ({{ $tt->hubungan_wakil }}) · HP {{ $tt->hp_wakil }}<br><span class="muted">Dengan surat kuasa bermeterai dan KTP wakil.</span>
        @elseif ($tt->cara === 'wisuda')
            Lulusan, tanda tangan pada daftar terima wisuda
        @else
            Lulusan sendiri
        @endif
    </td></tr>
    <tr><th>Dokumen yang diterima</th><td>{{ implode(', ', $tt->dokumenLabel()) }}</td></tr>
</table>

<div class="kotak" style="margin-top: 4mm;">
    @if ($tt->diisi_oleh === 'admin')
        Petugas menyatakan ijazah telah diserahkan kepada lulusan di atas dan datanya sudah diperiksa bersama penerima.
    @else
        Saya telah menerima ijazah di atas dan memeriksa bahwa nama, NIM, tempat dan tanggal lahir, program studi, serta gelar pada ijazah sudah sesuai.
    @endif
</div>

<table width="100%" style="margin-top: 6mm;">
    <tr>
        <td width="50%" align="center" valign="top">
            Penerima<br>
            @if ($p = $berkas($tt->ttd_penerima_path))
                <img src="{{ $p }}" style="height: 22mm;"><br>
            @else
                <div style="height: 22mm;" class="muted">{{ $tt->cara === 'wisuda' ? '(pada daftar terima wisuda)' : '' }}</div>
            @endif
            <b>{{ $tt->penerima === 'wakil' ? $tt->nama_wakil : $l->nama }}</b>
        </td>
        <td width="50%" align="center" valign="top">
            Petugas yang menyerahkan<br>
            <img src="{{ $berkas($tt->ttd_petugas_path) }}" style="height: 22mm;"><br>
            <b>{{ $tt->petugas->name }}</b>
        </td>
    </tr>
</table>

<p class="muted" style="margin-top: 8mm; font-size: 8.5pt;">Dokumen ini dibuat oleh PANADA pada {{ TandaTerimaService::waktu($tt->created_at) }}. Pindai QR untuk memeriksa keaslian di sistem (khusus petugas).</p>
</body>
</html>
