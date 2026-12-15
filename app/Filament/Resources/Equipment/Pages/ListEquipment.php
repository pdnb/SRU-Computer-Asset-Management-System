<?php

namespace App\Filament\Resources\Equipment\Pages;

use App\Exports\EquipmentExport;
use App\Filament\Pages\ImportMisEquipmentPage;
use App\Filament\Resources\Equipment\EquipmentResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListEquipment extends ListRecords
{
    protected static string $resource = EquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importFromMis')
                ->label('นำเข้าจาก MIS')
                ->color('gray')
                ->url(ImportMisEquipmentPage::getUrl()),
            Action::make('exportExcel')
                ->label('Export')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(fn (): BinaryFileResponse => Excel::download(
                    new EquipmentExport($this->getFilteredSortedTableQuery()),
                    'equipment-'.now()->format('Y-m-d').'.xlsx',
                )),
            CreateAction::make(),
        ];
    }
}
