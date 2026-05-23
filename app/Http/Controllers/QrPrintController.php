<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Desk;
use App\Services\QrCodeGenerator;

class QrPrintController extends Controller
{
    public function desk(Desk $desk)
    {
        $desk->loadMissing(['room.building']);
        $qrSvg = QrCodeGenerator::svg(QrCodeGenerator::deskUrl($desk->qr_token), size: 260);

        return view('qr.print-desk', compact('desk', 'qrSvg'));
    }

    public function asset(Asset $asset)
    {
        $asset->loadMissing([]);
        $qrSvg = QrCodeGenerator::svg(QrCodeGenerator::assetUrl($asset->qr_token), size: 260);

        return view('qr.print-asset', compact('asset', 'qrSvg'));
    }
}
