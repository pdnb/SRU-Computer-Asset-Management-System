<?php

namespace App\Filament\Resources\RoomInspections\Pages;

use App\Exports\RoomInspectionsExport;
use App\Filament\Resources\RoomInspections\RoomInspectionResource;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListRoomInspections extends ListRecords
{
    protected static string $resource = RoomInspectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportExcel')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(fn (): BinaryFileResponse => Excel::download(
                    new RoomInspectionsExport($this->getFilteredSortedTableQuery()),
                    'room-inspections-'.now()->format('Y-m-d').'.xlsx',
                )),
            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(fn (): StreamedResponse => response()->streamDownload(
                    fn () => print (Pdf::loadView('reports.room-inspections-list-pdf', [
                        'inspections' => $this->getFilteredSortedTableQuery()
                            ->with(['room.building', 'inspector'])
                            ->get(),
                        'generatedAt' => now(),
                    ])
                        ->setOptions([
                            'defaultFont' => 'sarabun',
                            'isFontSubsettingEnabled' => true,
                        ], mergeWithDefaults: true)
                        ->setPaper('a4', 'landscape')
                        ->output()),
                    'room-inspections-'.now()->format('Y-m-d').'.pdf',
                    ['Content-Type' => 'application/pdf'],
                )),
        ];
    }
}
