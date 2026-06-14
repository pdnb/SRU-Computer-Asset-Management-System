<?php

namespace App\Filament\Resources\Assets\Pages;

use App\Filament\Pages\ImportMisAssetsPage;
use App\Filament\Resources\Assets\AssetResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssets extends ListRecords
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importFromMis')
                ->label('นำเข้าจาก MIS')
                ->color('gray')
                ->url(ImportMisAssetsPage::getUrl()),
            CreateAction::make(),
        ];
    }
}
