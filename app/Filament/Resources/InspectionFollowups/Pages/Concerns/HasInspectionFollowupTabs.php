<?php

namespace App\Filament\Resources\InspectionFollowups\Pages\Concerns;

use App\Filament\Resources\InspectionFollowups\InspectionFollowupResource;
use App\Filament\Resources\InspectionFollowups\Pages\ListFacilityInspectionFollowups;
use App\Filament\Resources\InspectionFollowups\Pages\ListInspectionFollowups;
use App\Models\RoomInspectionFacilityCheck;
use App\Models\RoomInspectionItemAsset;
use Filament\Actions\Action;

trait HasInspectionFollowupTabs
{
    protected function getInspectionFollowupTabActions(): array
    {
        $isMissingTab = static::class === ListInspectionFollowups::class;
        $isFacilityTab = static::class === ListFacilityInspectionFollowups::class;

        return [
            Action::make('missing')
                ->label('ครุภัณฑ์หาย')
                ->badge(RoomInspectionItemAsset::openFollowups()->count())
                ->url(InspectionFollowupResource::getUrl('index'))
                ->color($isMissingTab ? 'primary' : 'gray'),
            Action::make('facilities')
                ->label('สิ่งอำนวยความสะดวก')
                ->badge(RoomInspectionFacilityCheck::openFollowups()->count())
                ->url(InspectionFollowupResource::getUrl('facilities'))
                ->color($isFacilityTab ? 'primary' : 'gray'),
        ];
    }
}
