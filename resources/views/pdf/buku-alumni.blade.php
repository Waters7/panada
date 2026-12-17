<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page :first { margin: 0; background-color: #FFFFFF; }
    @page isi { odd-footer-name: html_kaki; even-footer-name: html_kaki; background-color: #FBF6EA; }
    body { font-family: dejavusans; color: #2E4A63; font-size: 9.5pt; }
    .serif { font-family: dejavuserif; }
    .kepala { border-bottom: 0.6mm solid #0AA899; padding-bottom: 1.5mm; margin-bottom: 4mm; }
    .kepala td { vertical-align: bottom; }
    .kartu { width: 100%; height: 112mm; border: 0.25mm solid #E6DFCC; background: #FFFFFF; margin-bottom: 4mm; }
    .kartu td { vertical-align: middle; }
    .foto { width: 30mm; height: 40mm; }
    .siluet { width: 30mm; height: 40mm; background: #DCEEEA; color: #0D3F6E; text-align: center; font-family: dejavuserif; font-size: 26pt; font-weight: bold; }
    .nama { font-family: dejavuserif; font-weight: bold; font-size: 15pt; color: #0D3F6E; margin-bottom: 2mm; }
    .data td { padding: 0.8mm 0; font-size: 10pt; }
    .data .l { color: #0D3F6E; font-weight: bold; width: 24mm; }
</style>
</head>
<body>
<htmlpagefooter name="kaki">
    <table width="100%" style="font-size: 8pt; color: #55687A;"><tr><td>{{ $judul }} · Poltekkes Kemenkes Manado</td><td align="right">{PAGENO}</td></tr></table>
</htmlpagefooter>

{{-- Sampul: putih, logo Poltekkes besar, tahun akademik & tahun buku, lalu PANADA + BIB --}}
<div style="text-align: center; color: #0D3F6E; padding: 45mm 18mm 0;">
    <img src="{{ $logo }}" style="width: 160mm;">
    <div style="margin: 26mm auto 0; width: 44mm; height: 1.2mm; background: #0AA899;"></div>
    <p class="serif" style="font-size: 46pt; font-weight: bold; margin: 14mm 0 0;">Buku Alumni</p>
    @if ($tahunAkademik)
        <p style="font-size: 15pt; color: #2E4A63; margin: 8mm 0 0;">Tahun Akademik {{ $tahunAkademik }}</p>
    @endif
    <p class="serif" style="font-size: 30pt; font-weight: bold; color: #0AA899; margin: 4mm 0 0;">{{ $tahun }}</p>
    @if ($gelombang)
        <p style="font-size: 13pt; font-weight: bold; color: #0D3F6E; margin: 4mm 0 0;">{{ $gelombang }}</p>
    @endif
</div>
<div style="position: absolute; left: 18mm; right: 18mm; bottom: 16mm;">
    <table width="100%" cellpadding="0" cellspacing="0">
        <tr><td style="font-size: 8pt; color: #55687A; padding-bottom: 1.5mm;">powered by</td><td rowspan="2" style="vertical-align: bottom; text-align: right;"><img src="{{ $bib }}" style="height: 20mm;"></td></tr>
        <tr><td style="vertical-align: bottom; text-align: left;"><img src="{{ $panada }}" style="height: 14mm;"></td></tr>
    </table>
</div>

@foreach ($halaman as $i => $h)
    @continue($h['jenis'] === 'sampul')
    <pagebreak page-selector="isi" />
    @if ($h['jenis'] === 'sambutan')
        <p class="serif" style="font-size: 24pt; font-weight: bold; color: #0D3F6E; margin: 6mm 0 2mm;">Sambutan Direktur</p>
        <div style="height: 0.6mm; background: #0AA899; margin-bottom: 6mm;"></div>
        @if ($direktur['foto'])
            <img src="{{ $direktur['foto'] }}" style="float: right; width: 48mm; height: 64mm; margin: 1mm 0 4mm 7mm; border: 0.3mm solid #E6DFCC;">
        @endif
        <div style="font-size: 11pt; line-height: 1.55; text-align: justify; min-height: 70mm;">{!! nl2br(e($sambutan)) !!}</div>
        <div style="clear: both; margin-top: 12mm; text-align: right;">
            <p style="margin: 0; font-size: 11pt; font-weight: bold; color: #0D3F6E;">{{ $direktur['nama'] }}</p>
            <p style="margin: 1mm 0 0; font-size: 10pt;">{{ $direktur['jabatan'] }}</p>
        </div>
    @elseif ($h['jenis'] === 'daftar_isi')
        <p class="serif" style="font-size: 24pt; font-weight: bold; color: #0D3F6E; margin: 6mm 0 2mm;">Daftar Isi</p>
        <div style="height: 0.6mm; background: #0AA899; margin-bottom: 6mm;"></div>
        <table width="100%" style="font-size: 12pt; color: #0D3F6E;">
            @php $jur = null; $gel = null; @endphp
            @foreach ($h['isi'] as $d)
                @if ($d['gelombang'] !== $gel)
                    @php $gel = $d['gelombang']; $jur = null; @endphp
                    <tr><td colspan="2" style="padding: 6mm 0 0; font-size: 11pt; font-weight: bold; color: #0AA899;">{{ $gel }}</td></tr>
                @endif
                @if ($d['jurusan'] !== $jur)
                    @php $jur = $d['jurusan']; @endphp
                    <tr><td colspan="2" style="padding: 4mm 0 1mm; font-size: 9pt; color: #55687A; text-transform: uppercase;">Jurusan {{ $jur }}</td></tr>
                @endif
                <tr>
                    <td style="padding: 1.6mm 0; border-bottom: 0.3mm dotted #9FB3C6;">{{ $d['prodi'] }} <span style="font-size: 9pt; color: #55687A;">({{ $d['jumlah'] }} alumni)</span></td>
                    <td align="right" style="padding: 1.6mm 0; border-bottom: 0.3mm dotted #9FB3C6; width: 15mm;">{{ $d['halaman'] }}</td>
                </tr>
            @endforeach
        </table>
        <p style="margin-top: 8mm; font-size: 9.5pt;">Setiap program studi diurutkan menurut predikat kelulusan (Pujian, lalu Sangat Memuaskan, lalu lainnya), kemudian nama A sampai Z. Alumni dikelompokkan menurut gelombang wisuda.</p>
    @elseif ($h['jenis'] === 'alumni')
        <table width="100%" class="kepala"><tr>
            <td class="serif" style="font-size: 17pt; font-weight: bold; color: #0D3F6E;">{{ $h['prodi'] }}</td>
            <td align="right" style="font-size: 9pt; color: #55687A;">@if ($h['gelombang']){{ $h['gelombang'] }}<br>@endif<b style="color: #0D3F6E;">{{ $h['wisuda'] }}</b><br>Jurusan {{ $h['jurusan'] }}</td>
        </tr></table>
        @foreach ($h['alumni'] as $a)
            <table class="kartu" cellpadding="0" cellspacing="0"><tr>
                <td style="width: 46mm; height: 112mm; padding-left: 6mm;">
                    @if ($a['foto'])
                        <img src="{{ $a['foto'] }}" class="foto" style="width: 36mm; height: 48mm;">
                    @else
                        <table cellpadding="0" cellspacing="0" style="width: 36mm;"><tr><td class="siluet" style="width: 36mm; height: 48mm; vertical-align: middle;">{{ $a['inisial'] }}</td></tr></table>
                    @endif
                </td>
                <td style="padding: 0 6mm;">
                    <div class="nama">{{ $a['nama'] }}</div>
                    <table class="data" cellpadding="0" cellspacing="0">
                        <tr><td class="l">NIM</td><td>{{ $a['nim'] }}</td></tr>
                        <tr><td class="l">Prodi</td><td>{{ $a['prodi'] }}</td></tr>
                        <tr><td class="l">Lahir</td><td>{{ $a['lahir'] }}</td></tr>
                        <tr><td class="l">Predikat</td><td>{{ $a['predikat'] }}</td></tr>
                        <tr><td class="l">Email</td><td>{{ $a['email'] ?? '–' }}</td></tr>
                        <tr><td class="l">Judul KTI</td><td><i>{{ $a['judul'] ?: '–' }}</i></td></tr>
                    </table>
                </td>
            </tr></table>
        @endforeach
    @endif
@endforeach
</body>
</html>
