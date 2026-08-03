<?php

namespace App\Http\Controllers;

use App\Exports\RoomAssetsExport;
use App\Exports\RoomDesksExport;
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
            'building_id' => ['nullable'],
            'is_active' => ['nullable'],
            'trashed' => ['nullable', 'in:with,only'],
        ]);

        $roomIds = RoomListQuery::roomIds(RoomListQuery::filtersFromRequest($request));
        $date = now()->format('Y-m-d');

        return match ($validated['type']) {
            'desks' => Excel::download(
                new RoomDesksExport($roomIds),
                "desks-{$date}.xlsx",
            ),
            'assets' => Excel::download(
                new RoomAssetsExport($roomIds),
                "assets-{$date}.xlsx",
            ),
        };
    }
}
