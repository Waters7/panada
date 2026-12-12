<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 10pt; color: #111; }
    table.d { width: 100%; border-collapse: collapse; }
    table.d th, table.d td { border: 0.3mm solid #555; padding: 2mm; }
    table.d th { background: #EDEDED; }
</style></head><body>
@foreach ($kelompok as $agama => $peserta)
    @if (! $loop->first) <pagebreak /> @endif
    <h2 style="text-align: center; margin: 0;">DAFTAR HADIR</h2>
    <p style="text-align: center; margin: 1mm 0 5mm;">{{ $a->nama }}<br>{{ \App\Support\Tanggal::indo($a->waktu) }}, {{ $a->waktu->format('H.i') }} WITA · {{ $a->tempat }}<br><b>Agama {{ $agama }}</b>@if ($a->rohaniawan[$agama] ?? null) · Rohaniawan: {{ $a->rohaniawan[$agama] }}@endif</p>
    <table class="d" repeat_header="1">
        <thead><tr><th style="width: 9mm;">No</th><th>Nama</th><th style="width: 32mm;">NIM</th><th style="width: 38mm;">Prodi</th><th style="width: 34mm;">Tanda tangan</th></tr></thead>
        <tbody>
            @foreach ($peserta as $i => $p)
                <tr><td style="text-align: center;">{{ $loop->iteration }}</td><td>{{ $p->lulusan->nama }}</td><td>{{ $p->lulusan->nim }}</td><td>{{ $p->lulusan->prodi->nama_singkat }}</td><td style="height: 9mm;">{{ $p->hadir_at ? 'Hadir '.$p->hadir_at->format('H.i') : '' }}</td></tr>
            @endforeach
        </tbody>
    </table>
@endforeach
</body></html>
