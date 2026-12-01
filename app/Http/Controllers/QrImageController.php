<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Desk;
use App\Models\Equipment;
use App\Services\QrCodeGenerator;
use Illuminate\Http\Response;

class QrImageController extends Controller
{
    public function desk(Desk $desk): Response
    {
        $svg = QrCodeGenerator::svg(QrCodeGenerator::deskUrl($desk->qr_token));

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }

    public function equipment(Equipment $equipment): Response
    {
        $svg = QrCodeGenerator::svg(QrCodeGenerator::equipmentUrl($equipment->qr_token));

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }

    public function asset(Asset $asset): Response
    {
        $svg = QrCodeGenerator::svg(QrCodeGenerator::assetUrl($asset->qr_token));

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }
}
