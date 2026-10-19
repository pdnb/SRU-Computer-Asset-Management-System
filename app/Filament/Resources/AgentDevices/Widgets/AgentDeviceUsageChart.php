<?php

namespace App\Filament\Resources\AgentDevices\Widgets;

use App\Models\AgentDevice;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Model;

class AgentDeviceUsageChart extends ChartWidget
{
    public ?Model $record = null;

    protected ?string $heading = 'การใช้งาน CPU / RAM (24 ชั่วโมงล่าสุด)';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        /** @var AgentDevice|null $device */
        $device = $this->record;

        $metrics = $device
            ? $device->metrics()
                ->where('recorded_at', '>=', now()->subDay())
                ->orderBy('recorded_at')
                ->get(['cpu_percent', 'ram_percent', 'recorded_at'])
            : collect();

        return [
            'datasets' => [
                [
                    'label' => 'CPU %',
                    'data' => $metrics->pluck('cpu_percent')->all(),
                    'borderColor' => 'rgb(59, 130, 246)',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'pointRadius' => 0,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'RAM %',
                    'data' => $metrics->pluck('ram_percent')->all(),
                    'borderColor' => 'rgb(234, 179, 8)',
                    'backgroundColor' => 'rgba(234, 179, 8, 0.1)',
                    'pointRadius' => 0,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $metrics->map(fn ($metric) => $metric->recorded_at->format('H:i'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['min' => 0, 'max' => 100],
            ],
        ];
    }
}
