<?php

namespace App\Services;

/**
 * Ekspor tracer "Tracer_Poltekkes__dd-mm-yyyy.xls" sebenarnya tabel HTML.
 * Mengembalikan baris sebagai array asosiatif [judul kolom => nilai].
 * Judul kolom ganda diberi akhiran ".1", ".2" (mis. "Tanggal Lulus.1").
 */
class TracerHtmlReader
{
    /** @return list<array<string, string|null>> */
    public function baca(string $path): array
    {
        $html = file_get_contents($path);
        if ($html === false) {
            throw new \RuntimeException("Berkas tidak bisa dibaca: {$path}");
        }

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        $tabel = $dom->getElementsByTagName('table')->item(0);
        if (! $tabel) {
            throw new \RuntimeException('Tidak ada tabel di berkas tracer.');
        }

        $judul = [];
        $baris = [];
        foreach ($tabel->getElementsByTagName('tr') as $tr) {
            $sel = [];
            foreach ($tr->childNodes as $td) {
                if (in_array($td->nodeName, ['td', 'th'], true)) {
                    $sel[] = trim(preg_replace('/\s+/u', ' ', $td->textContent));
                }
            }
            if (! $sel) {
                continue;
            }
            if (! $judul) {
                $hitung = [];
                foreach ($sel as $j) {
                    $n = $hitung[$j] = ($hitung[$j] ?? -1) + 1;
                    $judul[] = $n ? "{$j}.{$n}" : $j;
                }

                continue;
            }
            $baris[] = array_combine($judul, array_map(fn ($v) => $v === '' ? null : $v, array_pad($sel, count($judul), null)));
        }

        return $baris;
    }
}
