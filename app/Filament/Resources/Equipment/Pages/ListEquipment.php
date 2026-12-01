<?php

namespace App\Filament\Resources\Equipment\Pages;

use App\Filament\Pages\ImportMisEquipmentPage;
use App\Filament\Resources\Equipment\EquipmentResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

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
            CreateAction::make(),
        ];
    }
}
