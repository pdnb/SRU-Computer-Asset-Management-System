<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ComputerUsageReport;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

/** กราฟชั่วโมงเปิดเครื่อง/ใช้งานรายวัน — ใช้ในหน้ารายงาน (รับตัวกรอง) และแดชบอร์ด (14 วันล่าสุด) */
class ComputerUsageDailyChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected static bool $isDiscovered = false;

    protected ?string $heading = 'ชั่วโมงการใช้งานเครื่องรายวัน';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 'full';

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public ?int $buildingId = null;

    public ?int $roomId = null;

    protected function getType(): string
    {
        return 'line';
    }

    public function getDescription(): ?string
    {
        return $this->fromDate === null ? '14 วันล่าสุด (ทุกห้อง)' : null;
    }

    protected function getData(): array
    {
        $daily = ComputerUsageReport::makeService(
            $this->fromDate ?? CarbonImmutable::today()->subDays(13)->toDateString(),
            $this->toDate,
            $this->buildingId,
            $this->roomId,
        )->daily();

        return [
            'datasets' => [
                [
                    'label' => 'ใช้งาน (ชม.)',
                    'data' => $daily->pluck('in_use_hours')->all(),
                    'borderColor' => 'rgb(34, 197, 94)',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.15)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'เปิดเครื่อง (ชม.)',
                    'data' => $daily->pluck('powered_hours')->all(),
                    'borderColor' => 'rgb(148, 163, 184)',
                    'backgroundColor' => 'rgba(148, 163, 184, 0.1)',
                    'tension' => 0.3,
                ],
            ],
            'labels' => $daily->map(fn (array $day) => CarbonImmutable::parse($day['date'])->format('d/m'))->all(),
        ];
    }
}
