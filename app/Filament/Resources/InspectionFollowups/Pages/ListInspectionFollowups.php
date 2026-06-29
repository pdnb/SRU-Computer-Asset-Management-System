<?php

namespace App\Filament\Resources\InspectionFollowups\Pages;

use App\Filament\Resources\InspectionFollowups\InspectionFollowupResource;
use App\Filament\Resources\InspectionFollowups\Pages\Concerns\HasInspectionFollowupTabs;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListInspectionFollowups extends ListRecords
{
    use HasInspectionFollowupTabs;

    protected static string $resource = InspectionFollowupResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'ติดตามการตรวจ';
    }

    protected function getHeaderActions(): array
    {
        return $this->getInspectionFollowupTabActions();
    }
}
