<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Actions\ExportRoomsExcelAction;
use App\Filament\Resources\Rooms\RoomResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRooms extends ListRecords
{
    protected static string $resource = RoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportRoomsExcelAction::make(),
            CreateAction::make(),
        ];
    }
}
