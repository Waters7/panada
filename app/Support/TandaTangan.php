<?php

namespace App\Support;

/** Merapikan gambar tanda tangan unggahan: buang tepi putih, latar putih jadi transparan, lebar maks 700 px. */
final class TandaTangan
{
    public static function rapikan(string $sumber, string $tujuan): void
    {
        $asli = imagecreatefromstring((string) file_get_contents($sumber));
        if (! $asli) {
            throw new \RuntimeException('Gambar tanda tangan tidak terbaca.');
        }
        $w = imagesx($asli);
        $h = imagesy($asli);
        $im = imagecreatetruecolor($w, $h);     // ratakan ke latar putih (PNG transparan juga)
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        imagecopy($im, $asli, 0, 0, 0, 0, $w, $h);

        [$x0, $y0, $x1, $y1] = [$w, $h, 0, 0];
        for ($y = 0; $y < $h; $y += 2) {
            for ($x = 0; $x < $w; $x += 2) {
                $c = imagecolorat($im, $x, $y);
                if (((($c >> 16) & 255) + (($c >> 8) & 255) + ($c & 255)) < 600) {
                    [$x0, $y0, $x1, $y1] = [min($x0, $x), min($y0, $y), max($x1, $x), max($y1, $y)];
                }
            }
        }
        if ($x1 <= $x0 || $y1 <= $y0) {
            throw new \RuntimeException('Gambar tanda tangan kosong.');
        }
        $m = 8;
        [$x0, $y0, $x1, $y1] = [max(0, $x0 - $m), max(0, $y0 - $m), min($w - 1, $x1 + $m), min($h - 1, $y1 + $m)];
        $cw = $x1 - $x0;
        $ch = $y1 - $y0;
        $k = min(1, 700 / $cw);
        $nw = max(1, (int) round($cw * $k));
        $nh = max(1, (int) round($ch * $k));
        $kecil = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($kecil, $im, 0, 0, $x0, $y0, $nw, $nh, $cw, $ch);

        $hasil = imagecreatetruecolor($nw, $nh);
        imagealphablending($hasil, false);
        imagesavealpha($hasil, true);
        for ($y = 0; $y < $nh; $y++) {
            for ($x = 0; $x < $nw; $x++) {
                $c = imagecolorat($kecil, $x, $y);
                [$r, $g, $b] = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
                $alpha = (int) round(127 * max(0, min(1, (($r + $g + $b) / 3 - 120) / 115)));
                imagesetpixel($hasil, $x, $y, imagecolorallocatealpha($hasil, $r, $g, $b, $alpha));
            }
        }
        imagepng($hasil, $tujuan);
    }
}
