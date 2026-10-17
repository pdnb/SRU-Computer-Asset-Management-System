<?php

namespace App\Http\Controllers;

use App\Exports\ComputerUsageExport;
use App\Filament\Pages\ComputerUsageReport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ComputerUsageExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ]);

        $service = ComputerUsageReport::makeService(
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            isset($validated['building_id']) ? (int) $validated['building_id'] : null,
            isset($validated['room_id']) ? (int) $validated['room_id'] : null,
        );

        $filename = sprintf('computer-usage-%s_%s.xlsx', $service->from()->toDateString(), $service->to()->toDateString());

        return Excel::download(new ComputerUsageExport($service), $filename);
    }
}
