<?php

namespace App\Filament\Resources\AgentDevices\Pages;

use App\Filament\Resources\AgentDevices\AgentDeviceResource;
use App\Filament\Resources\AgentDevices\Support\AgentCommandActions;
use App\Filament\Resources\AgentDevices\Support\AgentDeviceActions;
use App\Filament\Resources\AgentDevices\Widgets\AgentDeviceUsageChart;
use Filament\Resources\Pages\ViewRecord;

class ViewAgentDevice extends ViewRecord
{
    protected static string $resource = AgentDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AgentCommandActions::group(),
            AgentDeviceActions::linkAsset(),
            AgentDeviceActions::revoke(),
            AgentDeviceActions::delete(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            AgentDeviceUsageChart::class,
        ];
    }

    public function getTitle(): string
    {
        return $this->record->hostname ?? 'เครื่องคอมพิวเตอร์';
    }
}
