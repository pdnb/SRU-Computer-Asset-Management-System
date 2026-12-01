<?php

namespace App\Services;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeGenerator
{
    /**
     * Generate an SVG QR code string for the given URL.
     */
    public static function svg(string $url, int $size = 200): string
    {
        return (string) QrCode::format('svg')
            ->size($size)
            ->margin(1)
            ->errorCorrection('M')
            ->generate($url);
    }

    /**
     * Generate an SVG QR code as a base64 data URI for embedding in PDF.
     * dompdf requires SVG to be wrapped in an <img> data URI rather than inline.
     */
    public static function svgDataUri(string $url, int $size = 200): string
    {
        $svg = static::svg($url, $size);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public static function deskUrl(string $qrToken): string
    {
        return url('/d/'.$qrToken);
    }

    public static function assetUrl(string $qrToken): string
    {
        return url('/a/'.$qrToken);
    }

    public static function equipmentUrl(string $qrToken): string
    {
        return url('/e/'.$qrToken);
    }
}
