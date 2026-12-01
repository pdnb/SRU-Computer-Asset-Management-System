<?php

namespace App\Http\Controllers;

use App\Exports\RoomAssetsWorkbookExport;
use App\Exports\RoomDesksExport;
use App\Models\Room;
use App\Support\RoomListQuery;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RoomExcelExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'type' => ['required', 'in:desks,assets'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'building_id' => ['nullable'],
            'is_active' => ['nullable'],
            'trashed' => ['nullable', 'in:with,only'],
        ]);

        $date = now()->format('Y-m-d');
        $roomId = isset($validated['room_id']) ? (int) $validated['room_id'] : null;

        if ($roomId !== null) {
            $room = Room::query()->findOrFail($roomId);
            $roomIds = [$room->id];
            $includeUnassigned = false;
            $suffix = "{$room->code}-{$date}";
        } else {
            $roomIds = RoomListQuery::roomIds(RoomListQuery::filtersFromRequest($request));
            $includeUnassigned = true;
            $suffix = $date;
        }

        return match ($validated['type']) {
            'desks' => Excel::download(
                new RoomDesksExport($roomIds),
                "desks-{$suffix}.xlsx",
            ),
            'assets' => Excel::download(
                new RoomAssetsWorkbookExport($roomIds, $includeUnassigned),
                "assets-{$suffix}.xlsx",
            ),
        };
    }
}
