<?php

namespace App\Services;

use App\Models\Lulusan;
use App\Support\TataLetakIjazah;
use Carbon\CarbonInterface;
use RuntimeException;

/**
 * Merender draft ijazah sebagai GAMBAR PNG di server (aturan 2): teks tidak bisa diseleksi/disalin,
 * watermark diagonal berulang "DRAFT – BUKAN IJAZAH SAH – {NIM} – {dd/mm/yyyy HH:mm}" menyatu dengan piksel.
 */
class DraftRenderer
{
    /** piksel per mm */
    private const S = 5;

    public function __construct(private IjazahMerge $merge) {}

    public static function teksWatermark(Lulusan $l, CarbonInterface $waktu): string
    {
        return 'DRAFT – BUKAN IJAZAH SAH – '.$l->nim.' – '.$waktu->format('d/m/Y H:i');
    }

    public function png(Lulusan $l, ?CarbonInterface $waktu = null): string
    {
        $waktu ??= now();
        $w = TataLetakIjazah::LEBAR * self::S;
        $h = TataLetakIjazah::TINGGI * self::S;

        $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, true);
        imagesavealpha($im, false);

        // Blanko krem (#FAF0E6) + unsur pracetak tipis (hanya pada draft).
        imagefill($im, 0, 0, imagecolorallocate($im, 0xFA, 0xF0, 0xE6));
        $bingkai = imagecolorallocate($im, 0xC9, 0xB9, 0x8E);
        imagesetthickness($im, 2);
        imagerectangle($im, 10 * self::S, 10 * self::S, $w - 10 * self::S, $h - 10 * self::S, $bingkai);
        imagerectangle($im, 12 * self::S, 12 * self::S, $w - 12 * self::S, $h - 12 * self::S, $bingkai);
        $this->tempelLogo($im);

        $hitam = imagecolorallocate($im, 0x11, 0x11, 0x11);
        foreach (TataLetakIjazah::unsur($this->merge->data($l), draft: true) as $u) {
            $this->tulis($im, $u['teks'], $u['x'], $u['y'], $u['pt'], $u['gaya'], $u['rata'], $hitam);
        }

        $f = TataLetakIjazah::FOTO;
        imagesetthickness($im, 1);
        imagerectangle($im, (int) ($f['x1'] * self::S), (int) ($f['y1'] * self::S), (int) ($f['x2'] * self::S), (int) ($f['y2'] * self::S), $hitam);
        $abu = imagecolorallocate($im, 0x8A, 0x80, 0x70);
        $this->tulis($im, 'Pas foto 3 × 4', ($f['x1'] + $f['x2']) / 2, ($f['y1'] + $f['y2']) / 2 + 1.5, 9, 'regular', 'tengah', $abu);

        $this->watermark($im, self::teksWatermark($l, $waktu));

        ob_start();
        imagepng($im, null, 6);
        imagedestroy($im);

        return (string) ob_get_clean();
    }

    private function watermark(\GdImage $im, string $teks): void
    {
        // Merah transparan ±15%: alpha GD 0 (pekat) – 127 (bening).
        $merah = imagecolorallocatealpha($im, 0xC0, 0x10, 0x10, 104);
        $font = $this->font('bold');
        $ukuran = $this->ukuranGd(13);
        $sudut = 22;
        $box = imagettfbbox($ukuran, 0, $font, $teks);
        $langkah = abs($box[2] - $box[0]) + 14 * self::S;   // panjang teks + jarak, sepanjang garis miring
        $dx = $langkah * cos(deg2rad($sudut));
        $dy = $langkah * sin(deg2rad($sudut));
        $w = imagesx($im);
        $h = imagesy($im);

        // Garis-garis miring sejajar, jarak tegak 28 mm; tiap garis berisi teks berulang.
        for ($awal = 0; $awal < $h + $w * tan(deg2rad($sudut)); $awal += 28 * self::S) {
            for ($x = -$dx / 2, $y = $awal; $x < $w && $y > -$dy; $x += $dx, $y -= $dy) {
                imagettftext($im, $ukuran, $sudut, (int) $x, (int) $y, $merah, $font, $teks);
            }
        }
    }

    private function tempelLogo(\GdImage $im): void
    {
        $path = public_path('img/kemenkes-poltekkes.png');
        if (! is_file($path) || ! ($logo = @imagecreatefrompng($path))) {
            return;
        }
        $lebar = 72 * self::S;
        $tinggi = (int) round(imagesy($logo) * $lebar / imagesx($logo));
        $x = (int) (TataLetakIjazah::SUMBU * self::S - $lebar / 2);
        imagecopyresampled($im, $logo, $x, 16 * self::S, 0, 0, $lebar, $tinggi, imagesx($logo), imagesy($logo));
        imagedestroy($logo);
    }

    private function tulis(\GdImage $im, string $teks, float $x, float $y, float $pt, string $gaya, string $rata, int $warna): void
    {
        if ($teks === '') {
            return;
        }
        $font = $this->font($gaya);
        $ukuran = $this->ukuranGd($pt);
        $box = imagettfbbox($ukuran, 0, $font, $teks);
        $lebar = abs($box[2] - $box[0]);
        $px = $x * self::S;
        $px = match ($rata) {
            'tengah' => $px - $lebar / 2,
            'kanan' => $px - $lebar,
            default => $px,
        };
        imagettftext($im, $ukuran, 0, (int) round($px), (int) round($y * self::S), $warna, $font, $teks);
    }

    /** Ukuran pt dokumen → ukuran GD (GD memakai 96 dpi). */
    private function ukuranGd(float $pt): float
    {
        $tinggiPx = $pt * 0.352778 * self::S;

        return $tinggiPx * 72 / 96;
    }

    private function font(string $gaya): string
    {
        static $cache = [];
        if (isset($cache[$gaya])) {
            return $cache[$gaya];
        }
        $dir = rtrim((string) config('panada.huruf.dir'), '/\\');
        foreach ((array) config("panada.huruf.{$gaya}") as $berkas) {
            // Cadangan di Linux/CI: DejaVu bawaan mPDF & sistem (posisi tetap sama, bentuk huruf berbeda).
            foreach ([$dir.'/'.$berkas, storage_path('fonts/'.$berkas), base_path('vendor/mpdf/mpdf/ttfonts/'.$berkas), '/usr/share/fonts/truetype/dejavu/'.$berkas] as $p) {
                if (is_file($p)) {
                    return $cache[$gaya] = $p;
                }
            }
        }

        throw new RuntimeException("Huruf ijazah '{$gaya}' tidak ditemukan. Atur PANADA_FONT_DIR.");
    }
}
