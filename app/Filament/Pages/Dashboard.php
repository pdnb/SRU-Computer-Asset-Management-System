<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AssetStatusChart;
use App\Filament\Widgets\CampusHealthOverview;
use App\Filament\Widgets\ComputerUsageDailyChart;
use App\Filament\Widgets\ComputerUsageOverview;
use App\Filament\Widgets\OpenRepairTicketsTable;
use App\Filament\Widgets\PendingApprovalsTable;
use App\Filament\Widgets\RepairTicketTrendChart;
use App\Filament\Widgets\RoomsNeedingAttentionTable;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'แดชบอร์ด';

    protected static ?string $title = 'ภาพรวมระบบ';

    /**
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [
            CampusHealthOverview::class,
            ComputerUsageOverview::class,
            ComputerUsageDailyChart::class,
            AssetStatusChart::class,
            RepairTicketTrendChart::class,
            // PendingApprovalsTable::class,
            RoomsNeedingAttentionTable::class,
            OpenRepairTicketsTable::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
