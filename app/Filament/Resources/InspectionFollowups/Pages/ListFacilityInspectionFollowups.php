<?php

namespace App\Filament\Resources\InspectionFollowups\Pages;

use App\Filament\Resources\InspectionFollowups\FacilityInspectionFollowupResource;
use App\Filament\Resources\InspectionFollowups\Pages\Concerns\HasInspectionFollowupTabs;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListFacilityInspectionFollowups extends ListRecords
{
    use HasInspectionFollowupTabs;

    protected static string $resource = FacilityInspectionFollowupResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'ติดตามการตรวจ';
    }

    protected function getHeaderActions(): array
    {
        return $this->getInspectionFollowupTabActions();
    }
}
