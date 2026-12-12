<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR sebagai SVG memakai bacon/bacon-qr-code v3 (sudah dipasang Fortify untuk 2FA).
 * simplesoftwareio/simple-qrcode tidak dipakai karena membutuhkan bacon v2 yang bentrok dengan Fortify.
 */
final class Qr
{
    public static function svg(string $teks, int $ukuran = 160): string
    {
        $renderer = new ImageRenderer(new RendererStyle($ukuran, 1), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($teks);
    }

    public static function dataUri(string $teks, int $ukuran = 160): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($teks, $ukuran));
    }
}
