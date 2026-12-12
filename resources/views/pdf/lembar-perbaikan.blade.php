{{-- Tiruan templates/format_perbaikan_ijazah.docx untuk mPDF. Posisi mm dari docs/FORMAT-CETAK.md bagian 2. --}}
<html>
<head>
<style>
    body { font-size: 12pt; color: #000; }
    .pin { text-align: right; font-size: 9pt; height: 4mm; line-height: 4mm; margin: 0 0 12.35mm 0; }
    table.perbaikan { border-collapse: collapse; margin: 0 auto; width: 200mm; }
    table.perbaikan th, table.perbaikan td {
        width: 100mm; height: 9.17mm; border: 1pt solid #777777; padding: 1.76mm;
        text-align: center; vertical-align: middle; font-size: 12pt;
    }
    table.perbaikan th { background: #EDEDED; font-weight: bold; }
</style>
</head>
<body>
<div class="pin">Nomor Ijazah Nasional : {{ $p->pin_baru }}</div>
<div style="height: 39.95mm; line-height: 1px; font-size: 1pt;">&nbsp;</div>
<table class="perbaikan" repeat_header="1">
    <thead><tr><th>Tertulis</th><th>Seharusnya</th></tr></thead>
    <tbody>
    @foreach ($p->baris as $b)
        <tr><td>{{ $b['tertulis'] }}</td><td>{{ $b['seharusnya'] }}</td></tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
