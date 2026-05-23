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

    public static function deskUrl(string $qrToken): string
    {
        return url('/d/' . $qrToken);
    }

    public static function assetUrl(string $qrToken): string
    {
        return url('/a/' . $qrToken);
    }
}
