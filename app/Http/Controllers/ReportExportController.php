<?php

namespace App\Http\Controllers;

use App\Filament\Pages\RoomInspectionReport;
use App\Models\Room;
use App\Services\DeskReadinessReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportExportController extends Controller
{
    public function deskReadiness(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;
        $roomId = $request->filled('room_id') ? $request->integer('room_id') : null;

        if ($roomId !== null) {
            $room = Room::query()->find($roomId);

            if ($room === null) {
                abort(404, 'ไม่พบห้องที่ระบุ');
            }

            if ($buildingId !== null && $room->building_id !== $buildingId) {
                abort(422, 'ห้องที่เลือกไม่อยู่ในอาคารที่ระบุ');
            }

            $buildingId ??= $room->building_id;
        }

        $service = new DeskReadinessReportService($buildingId, $roomId);

        $filename = 'desk-readiness-report-'.now()->format('Y-m-d').'.pdf';

        return Pdf::loadView('reports.desk-readiness-pdf', [
            'deskCounts' => $service->deskCounts(),
            'assetSlotCounts' => $service->assetSlotCounts(),
            'rooms' => $service->rooms(),
            'deskGrid' => $service->deskGrid(),
            'scopeLabel' => $service->scopeLabel(),
            'generatedAt' => now(),
        ])
            ->setOptions([
                'defaultFont' => 'sarabun',
                'isFontSubsettingEnabled' => true,
            ], mergeWithDefaults: true)
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }

    public function roomInspection(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $buildingId = $request->filled('building_id') ? $request->integer('building_id') : null;
        $roomId = $request->filled('room_id') ? $request->integer('room_id') : null;

        if ($roomId !== null) {
            $room = Room::query()->find($roomId);

            if ($room === null) {
                abort(404, 'ไม่พบห้องที่ระบุ');
            }

            if ($buildingId !== null && $room->building_id !== $buildingId) {
                abort(422, 'ห้องที่เลือกไม่อยู่ในอาคารที่ระบุ');
            }

            $buildingId ??= $room->building_id;
        }

        $service = RoomInspectionReport::makeService($request->string('week_start')->toString() ?: null, $buildingId, $roomId);
        $weekStart = $service->weekStart();

        $filename = sprintf('room-inspection-weekly-%d-W%02d.pdf', $weekStart->isoWeekYear(), $weekStart->isoWeek());

        return Pdf::loadView('reports.room-inspection-pdf', [
            'summary' => $service->summary(),
            'previousSummary' => $service->previousWeekSummary(),
            'dailyBreakdown' => $service->dailyBreakdown(),
            'assetOutcomeCounts' => $service->assetOutcomeCounts(),
            'facilityOutcomeCounts' => $service->facilityOutcomeCounts(),
            'roomRows' => $service->roomRows(),
            'uninspectedRooms' => $service->uninspectedRooms(),
            'discrepancies' => $service->discrepancies(),
            'weekLabel' => $service->weekLabel(),
            'scopeLabel' => $service->scopeLabel(),
            'generatedAt' => now(),
        ])
            ->setOptions([
                'defaultFont' => 'sarabun',
                'isFontSubsettingEnabled' => true,
            ], mergeWithDefaults: true)
            ->setPaper('a4', 'portrait')
            ->stream($filename);
    }
}
