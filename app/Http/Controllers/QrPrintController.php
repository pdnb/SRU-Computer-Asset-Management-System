<?php

namespace App\Http\Controllers;

use App\Data\QrPrintSheetSettings;
use App\Enums\QrPrintTemplateType;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\QrPrintTemplate;
use App\Models\Room;
use App\Services\QrTemplateRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class QrPrintController extends Controller
{
    private const MAX_ITEMS = 150;

    public function __construct(
        private QrTemplateRenderer $renderer,
    ) {}

    public function desk(Desk $desk): Response
    {
        $desk->loadMissing(['room.building']);

        return $this->streamForType(
            QrPrintTemplateType::Desk,
            collect([$desk]),
            request(),
            "qr-desk-{$desk->id}.pdf",
        );
    }

    public function asset(Asset $asset): Response
    {
        return $this->streamForType(
            QrPrintTemplateType::Asset,
            collect([$asset]),
            request(),
            "qr-asset-{$asset->id}.pdf",
        );
    }

    public function equipment(Equipment $equipment): Response
    {
        return $this->streamForType(
            QrPrintTemplateType::Asset,
            collect([$equipment]),
            request(),
            "qr-equipment-{$equipment->id}.pdf",
        );
    }

    public function equipmentList(Request $request): Response
    {
        $equipment = $this->resolveEquipment($request);

        if ($equipment->isEmpty()) {
            abort(404, 'ไม่พบครุภัณฑ์ที่ระบุ');
        }

        return $this->streamForType(
            QrPrintTemplateType::Asset,
            $equipment,
            $request,
            'qr-equipment.pdf',
        );
    }

    public function desks(Request $request): Response
    {
        $desks = $this->resolveDesks($request);

        if ($desks->isEmpty()) {
            abort(404, 'ไม่พบโต๊ะที่ระบุ');
        }

        return $this->streamForType(
            QrPrintTemplateType::Desk,
            $desks,
            $request,
            'qr-desks.pdf',
        );
    }

    public function assets(Request $request): Response
    {
        $assets = $this->resolveAssets($request);

        if ($assets->isEmpty()) {
            abort(404, 'ไม่พบครุภัณฑ์ที่ระบุ');
        }

        return $this->streamForType(
            QrPrintTemplateType::Asset,
            $assets,
            $request,
            'qr-assets.pdf',
        );
    }

    /**
     * @param  Collection<int, Asset|Desk|Equipment>  $models
     */
    private function streamForType(
        QrPrintTemplateType $type,
        $models,
        Request $request,
        string $filename,
    ): Response {
        $template = QrPrintTemplate::defaultForType($type);
        $sheet = QrPrintSheetSettings::fromRequestOverrides(
            $request->only(['paper', 'orientation', 'columns', 'rows', 'margin', 'gap']),
            $template,
        );

        return $this->renderer->streamPdf($template, $models, $sheet, $filename);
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

    private function resolveEquipment(Request $request)
    {
        if ($request->filled('room')) {
            $room = Room::findOrFail($request->integer('room'));

            return Equipment::where('room_id', $room->id)
                ->orderBy('asset_code')
                ->limit(self::MAX_ITEMS)
                ->get();
        }

        if ($request->filled('location')) {
            $location = Location::findOrFail($request->integer('location'));

            return Equipment::where('location_id', $location->id)
                ->orderBy('asset_code')
                ->limit(self::MAX_ITEMS)
                ->get();
        }

        if ($request->filled('ids')) {
            $ids = $this->parseIds($request->string('ids'));

            return Equipment::whereIn('id', $ids)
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
