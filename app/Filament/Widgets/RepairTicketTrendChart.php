<?php

namespace App\Filament\Widgets;

use App\Services\AdminDashboardStats;
use Filament\Widgets\ChartWidget;

class RepairTicketTrendChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'แนวโน้มใบงานซ่อม';

    protected ?string $description = 'จำนวนใบงานที่เปิดและปิดรายเดือน (6 เดือนล่าสุด)';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $trend = AdminDashboardStats::repairTrend();

        return [
            'datasets' => [
                [
                    'label' => 'เปิดใบงาน',
                    'data' => $trend['opened'],
                    'borderColor' => 'rgb(59, 130, 246)',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'fill' => true,
                ],
                [
                    'label' => 'ปิดงานแล้ว',
                    'data' => $trend['completed'],
                    'borderColor' => 'rgb(34, 197, 94)',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)',
                    'fill' => true,
                ],
            ],
            'labels' => $trend['labels'],
        ];
    }
}
