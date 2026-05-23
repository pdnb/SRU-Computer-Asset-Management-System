<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Desk;
use App\Models\Room;
use App\Services\QrCodeGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class QrPrintController extends Controller
{
    private const MAX_ITEMS = 150;

    public function desk(Desk $desk): Response
    {
        $desk->loadMissing(['room.building']);
        $cards = [['model' => $desk, 'qrData' => QrCodeGenerator::svgDataUri(QrCodeGenerator::deskUrl($desk->qr_token), size: 200)]];

        return $this->streamDeskPdf($cards, "qr-desk-{$desk->id}.pdf");
    }

    public function asset(Asset $asset): Response
    {
        $cards = [['model' => $asset, 'qrData' => QrCodeGenerator::svgDataUri(QrCodeGenerator::assetUrl($asset->qr_token), size: 200)]];

        return $this->streamAssetPdf($cards, "qr-asset-{$asset->id}.pdf");
    }

    public function desks(Request $request): Response
    {
        $desks = $this->resolveDesks($request);

        if ($desks->isEmpty()) {
            abort(404, 'ไม่พบโต๊ะที่ระบุ');
        }

        $cards = $desks->map(fn (Desk $desk) => [
            'model'  => $desk,
            'qrData'  => QrCodeGenerator::svgDataUri(QrCodeGenerator::deskUrl($desk->qr_token), size: 200),
        ])->all();

        return $this->streamDeskPdf($cards, 'qr-desks.pdf');
    }

    public function assets(Request $request): Response
    {
        $assets = $this->resolveAssets($request);

        if ($assets->isEmpty()) {
            abort(404, 'ไม่พบครุภัณฑ์ที่ระบุ');
        }

        $cards = $assets->map(fn (Asset $asset) => [
            'model'  => $asset,
            'qrData'  => QrCodeGenerator::svgDataUri(QrCodeGenerator::assetUrl($asset->qr_token), size: 200),
        ])->all();

        return $this->streamAssetPdf($cards, 'qr-assets.pdf');
    }

    private function streamDeskPdf(array $cards, string $filename): Response
    {
        return Pdf::loadView('qr.pdf-desk', ['cards' => $cards])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    private function streamAssetPdf(array $cards, string $filename): Response
    {
        return Pdf::loadView('qr.pdf-asset', ['cards' => $cards])
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    private function resolveDesks(Request $request)
    {
        if ($request->filled('room')) {
            $room = Room::findOrFail($request->integer('room'));

            return Desk::with(['room.building'])
                ->where('room_id', $room->id)
                ->where('is_active', true)
                ->orderBy('desk_number')
                ->limit(self::MAX_ITEMS)
                ->get();
        }

        if ($request->filled('ids')) {
            $ids = $this->parseIds($request->string('ids'));

            return Desk::with(['room.building'])
                ->whereIn('id', $ids)
                ->orderBy('desk_number')
                ->get();
        }

        abort(404);
    }

    private function resolveAssets(Request $request)
    {
        if ($request->filled('room')) {
            $room = Room::findOrFail($request->integer('room'));

            $assetIds = Desk::where('room_id', $room->id)
                ->where('is_active', true)
                ->get(['case_asset_id', 'monitor_asset_id'])
                ->flatMap(fn (Desk $d) => [$d->case_asset_id, $d->monitor_asset_id])
                ->filter()
                ->unique()
                ->values();

            return Asset::whereIn('id', $assetIds)
                ->orderBy('asset_code')
                ->limit(self::MAX_ITEMS)
                ->get();
        }

        if ($request->filled('ids')) {
            $ids = $this->parseIds($request->string('ids'));

            return Asset::whereIn('id', $ids)
                ->orderBy('asset_code')
                ->get();
        }

        abort(404);
    }

    private function parseIds(string $raw): array
    {
        $ids = collect(explode(',', $raw))
            ->map(fn (string $v) => (int) trim($v))
            ->filter(fn (int $v) => $v > 0)
            ->unique()
            ->take(self::MAX_ITEMS)
            ->values()
            ->all();

        if (empty($ids)) {
            abort(404);
        }

        return $ids;
    }
}
