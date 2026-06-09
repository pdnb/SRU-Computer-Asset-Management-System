<?php

namespace App\Filament\Widgets;

use App\Enums\AssetStatus;
use App\Services\AdminDashboardStats;
use Filament\Widgets\ChartWidget;

class AssetStatusChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'สถานะครุภัณฑ์';

    protected ?string $description = 'จำนวนครุภัณฑ์แยกตามสถานะ';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = AdminDashboardStats::assetStatusCounts();

        $labels = [];
        $data = [];
        $colors = [];

        foreach (AssetStatus::cases() as $status) {
            $labels[] = $status->label();
            $data[] = $counts[$status->value] ?? 0;
            $colors[] = match ($status->trafficLightColor()) {
                'green' => 'rgb(34, 197, 94)',
                'yellow' => 'rgb(234, 179, 8)',
                'red' => 'rgb(239, 68, 68)',
                default => 'rgb(148, 163, 184)',
            };
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => $colors,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
