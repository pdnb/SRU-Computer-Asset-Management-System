<?php

namespace App\Filament\Resources\QrPrintTemplates\Pages;

use App\Filament\Resources\QrPrintTemplates\QrPrintTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQrPrintTemplates extends ListRecords
{
    protected static string $resource = QrPrintTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
