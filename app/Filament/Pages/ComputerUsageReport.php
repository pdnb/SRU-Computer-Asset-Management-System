<?php

namespace App\Filament\Pages;

use App\Models\Building;
use App\Models\Room;
use App\Services\UsageReportService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class ComputerUsageReport extends Page
{
    public const MAX_RANGE_DAYS = 366;

    protected static ?string $navigationLabel = 'สถิติการใช้งานเครื่อง';

    protected static ?string $title = 'สถิติการใช้งานเครื่องคอมพิวเตอร์';

    protected static string|UnitEnum|null $navigationGroup = 'รายงาน';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $slug = 'computer-usage-report';

    protected string $view = 'filament.pages.computer-usage-report';

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public ?int $buildingId = null;

    public ?int $roomId = null;

    public function mount(): void
    {
        $this->fromDate = now()->subDays(29)->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function updatedBuildingId(mixed $value): void
    {
        $this->buildingId = filled($value) ? (int) $value : null;
        $this->roomId = null;
    }

    public function updatedRoomId(mixed $value): void
    {
        $this->roomId = filled($value) ? (int) $value : null;
    }

    public function filterForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('ขอบเขตรายงาน')
                    ->description('ช่วงวันที่ อาคาร และห้อง — อัปเดตรายงานทันทีเมื่อเลือก')
                    ->icon(Heroicon::OutlinedFunnel)
                    ->iconColor('primary')
                    ->compact()
                    ->schema([
                        Grid::make()
                            ->schema([
                                DatePicker::make('fromDate')
                                    ->label('ตั้งแต่วันที่')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->maxDate(fn (Get $get) => $get('toDate'))
                                    ->live(),
                                DatePicker::make('toDate')
                                    ->label('ถึงวันที่')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->minDate(fn (Get $get) => $get('fromDate'))
                                    ->maxDate(now())
                                    ->live(),
                                Select::make('buildingId')
                                    ->label('อาคาร')
                                    ->placeholder('ทั้งหมด')
                                    ->options(fn (): array => Building::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (): void {
                                        $this->roomId = null;
                                    })
                                    ->native(false),
                                Select::make('roomId')
                                    ->label('ห้อง')
                                    ->placeholder('ทุกห้องในอาคาร')
                                    ->options(fn (): array => $this->buildingId === null ? [] : Room::query()
                                        ->where('building_id', $this->buildingId)
                                        ->orderBy('ordering')
                                        ->get()
                                        ->mapWithKeys(fn (Room $room) => [$room->id => "{$room->code} — {$room->name}"])
                                        ->all())
                                    ->searchable()
                                    ->disabled(fn (Get $get): bool => blank($get('buildingId')))
                                    ->live()
                                    ->native(false),
                            ])
                            ->columns(['default' => 1, 'md' => 2, 'xl' => 4]),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportExcel')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                ->url(fn (): string => route('admin.reports.computer-usage.excel', $this->filterParameters())),
        ];
    }

    /**
     * @return array{from: string, to: string, building_id?: int, room_id?: int}
     */
    public function filterParameters(): array
    {
        $service = $this->reportService();

        return array_filter([
            'from' => $service->from()->toDateString(),
            'to' => $service->to()->toDateString(),
            'building_id' => $this->buildingId,
            'room_id' => $this->roomId,
        ]);
    }

    public function reportService(): UsageReportService
    {
        return self::makeService($this->fromDate, $this->toDate, $this->buildingId, $this->roomId);
    }

    /** สร้าง service จากค่าตัวกรอง (ใช้ร่วมกับ export) โดยจำกัดช่วงไม่เกิน MAX_RANGE_DAYS */
    public static function makeService(?string $from, ?string $to, ?int $buildingId, ?int $roomId): UsageReportService
    {
        $toDate = $to ? CarbonImmutable::parse($to) : CarbonImmutable::today();
        $fromDate = $from ? CarbonImmutable::parse($from) : $toDate->subDays(29);

        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        if ($fromDate->diffInDays($toDate) >= self::MAX_RANGE_DAYS) {
            $fromDate = $toDate->subDays(self::MAX_RANGE_DAYS - 1);
        }

        return new UsageReportService($fromDate, $toDate, $buildingId, $roomId);
    }

    /**
     * @return array{start: int, end: int, days: list<int>}
     */
    public function openingHours(): array
    {
        return config('agent.opening_hours');
    }

    /**
     * @return Collection<int, string>
     */
    public function dayLabels(): Collection
    {
        return collect(UsageReportService::DAY_LABELS);
    }
}
