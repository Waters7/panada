<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style> body { font-family: dejavusans; font-size: 9pt; color: #111; } td.k { border: 0.3mm dashed #888; padding: 3mm; width: 50%; height: 52mm; vertical-align: top; } </style>
</head><body>
<table width="100%" cellspacing="3mm">
    @foreach ($peserta->chunk(2) as $baris)
        <tr>
            @foreach ($baris as $p)
                <td class="k">
                    <table width="100%"><tr>
                        <td style="vertical-align: top;">
                            <b>{{ $a->nama }}</b><br>{{ \App\Support\Tanggal::indo($a->waktu) }} · {{ $a->tempat }}<br><br>
                            <span style="font-size: 12pt; font-weight: bold;">{{ $p->lulusan->nama }}</span><br>
                            NIM {{ $p->lulusan->nim }}<br>{{ $p->lulusan->prodi->nama_singkat }}<br>Agama {{ $p->lulusan->agama ?: '–' }}
                        </td>
                        <td style="width: 34mm; text-align: right;"><img src="{{ \App\Support\Qr::dataUri(\Illuminate\Support\Facades\URL::signedRoute('admin.sumpah.hadir', $p), 240) }}" width="32mm" height="32mm"></td>
                    </tr></table>
                </td>
            @endforeach
            @if ($baris->count() === 1) <td></td> @endif
        </tr>
    @endforeach
</table>
</body></html>
