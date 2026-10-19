<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ComputerUsageReport;
use App\Filament\Resources\AgentDevices\AgentDeviceResource;
use App\Models\AgentDevice;
use App\Services\UsageReportService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ComputerUsageOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $total = AgentDevice::query()->whereNull('revoked_at')->count();
        $online = AgentDevice::query()->online()->count();
        $week = (new UsageReportService(now()->startOfWeek(), now()))->summary();

        return [
            Stat::make('เครื่องออนไลน์ตอนนี้', "{$online} / {$total}")
                ->description($total > 0 ? round($online / $total * 100).'% ของเครื่องที่ติดตั้ง agent' : 'ยังไม่มีเครื่องติดตั้ง agent')
                ->descriptionIcon(Heroicon::OutlinedComputerDesktop)
                ->color('success')
                ->url(AgentDeviceResource::getUrl('index')),

            Stat::make('ชั่วโมงใช้งานสัปดาห์นี้', number_format($week['in_use_hours'], 1))
                ->description('เปิดเครื่องรวม '.number_format($week['powered_hours'], 1).' ชม.')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('info')
                ->url(ComputerUsageReport::getUrl()),

            Stat::make('อัตราการใช้ห้องแล็บสัปดาห์นี้', $week['utilization'].'%')
                ->description('ในเวลาเปิดบริการ')
                ->descriptionIcon(Heroicon::OutlinedChartBar)
                ->color('primary')
                ->url(ComputerUsageReport::getUrl()),
        ];
    }
}
