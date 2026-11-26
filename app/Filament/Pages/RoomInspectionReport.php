<?php

namespace App\Filament\Pages;

use App\Models\Building;
use App\Models\Room;
use App\Services\RoomInspectionReportService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Throwable;
use UnitEnum;

class RoomInspectionReport extends Page
{
    protected static ?string $navigationLabel = 'สรุปตรวจเช็คห้องรายสัปดาห์';

    protected static ?string $title = 'รายงานสรุปการตรวจเช็คห้องรายสัปดาห์';

    protected static string|UnitEnum|null $navigationGroup = 'รายงาน';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $slug = 'room-inspection-weekly-report';

    protected string $view = 'filament.pages.room-inspection-report';

    public ?string $weekStart = null;

    public ?int $buildingId = null;

    public ?int $roomId = null;

    private ?RoomInspectionReportService $service = null;

    private ?string $serviceKey = null;

    public function mount(): void
    {
        $this->weekStart = self::currentWeekStart()->toDateString();
    }

    public function updatedWeekStart(mixed $value): void
    {
        $this->weekStart = self::resolveWeekStart(filled($value) ? (string) $value : null)->toDateString();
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

    public function shiftWeek(int $weeks): void
    {
        $target = self::resolveWeekStart($this->weekStart)->addWeeks($weeks);

        if ($target->gt(self::currentWeekStart())) {
            $target = self::currentWeekStart();
        }

        $this->weekStart = $target->toDateString();
    }

    public function goToCurrentWeek(): void
    {
        $this->weekStart = self::currentWeekStart()->toDateString();
    }

    public function isCurrentWeek(): bool
    {
        return self::resolveWeekStart($this->weekStart)->gte(self::currentWeekStart());
    }

    public function filterForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('ขอบเขตรายงาน')
                    ->description('เลือกสัปดาห์ (จันทร์–อาทิตย์) อาคาร และห้อง — อัปเดตรายงานทันทีเมื่อเลือก')
                    ->icon(Heroicon::OutlinedFunnel)
                    ->iconColor('primary')
                    ->compact()
                    ->headerActions([
                        Action::make('previousWeek')
                            ->label('สัปดาห์ก่อน')
                            ->icon(Heroicon::OutlinedChevronLeft)
                            ->color('gray')
                            ->size('sm')
                            ->action(fn () => $this->shiftWeek(-1)),
                        Action::make('currentWeek')
                            ->label('สัปดาห์นี้')
                            ->color('gray')
                            ->size('sm')
                            ->disabled(fn (): bool => $this->isCurrentWeek())
                            ->action(fn () => $this->goToCurrentWeek()),
                        Action::make('nextWeek')
                            ->label('สัปดาห์ถัดไป')
                            ->icon(Heroicon::OutlinedChevronRight)
                            ->iconPosition(IconPosition::After)
                            ->color('gray')
                            ->size('sm')
                            ->disabled(fn (): bool => $this->isCurrentWeek())
                            ->action(fn () => $this->shiftWeek(1)),
                    ])
                    ->schema([
                        Grid::make()
                            ->schema([
                                DatePicker::make('weekStart')
                                    ->label('เลือกสัปดาห์ (วันใดก็ได้ในสัปดาห์)')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->firstDayOfWeek(1)
                                    ->maxDate(now())
                                    ->live(),
                                Select::make('buildingId')
                                    ->label('อาคาร')
                                    ->placeholder('ทั้งหมด')
                                    ->options(fn (): array => $this->buildingOptions()->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function (): void {
                                        $this->roomId = null;
                                    })
                                    ->native(false),
                                Select::make('roomId')
                                    ->label('ห้องเรียน')
                                    ->placeholder('ทุกห้องในอาคาร')
                                    ->options(fn (): array => $this->roomOptions()->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->disabled(fn (Get $get): bool => blank($get('buildingId')))
                                    ->live()
                                    ->native(false),
                            ])
                            ->columns(['default' => 1, 'md' => 3]),
                        View::make('components.filament.report-scope-bar')
                            ->viewData(fn (): array => [
                                'buildingName' => $this->selectedBuildingName(),
                                'roomName' => $this->selectedRoomName(),
                            ])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function getHeading(): string|Htmlable
    {
        return 'รายงานสรุปการตรวจเช็คห้องรายสัปดาห์';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->reportService()->weekLabel();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('admin.reports.room-inspection.pdf', array_filter([
                    'week_start' => $this->reportService()->weekStart()->toDateString(),
                    'building_id' => $this->buildingId,
                    'room_id' => $this->roomId,
                ])))
                ->openUrlInNewTab(),
        ];
    }

    public function reportService(): RoomInspectionReportService
    {
        $key = implode('|', [$this->weekStart, $this->buildingId, $this->roomId]);

        if ($this->service === null || $this->serviceKey !== $key) {
            $this->service = self::makeService($this->weekStart, $this->buildingId, $this->roomId);
            $this->serviceKey = $key;
        }

        return $this->service;
    }

    public static function makeService(?string $weekStart, ?int $buildingId, ?int $roomId): RoomInspectionReportService
    {
        return new RoomInspectionReportService(self::resolveWeekStart($weekStart), $buildingId, $roomId);
    }

    /**
     * Snaps any date to the Monday of its week; invalid, empty or future dates fall back to the current week.
     */
    public static function resolveWeekStart(?string $date): CarbonImmutable
    {
        if (blank($date)) {
            return self::currentWeekStart();
        }

        try {
            $weekStart = RoomInspectionReportService::normalizeWeekStart(CarbonImmutable::parse($date, config('app.timezone')));
        } catch (Throwable) {
            return self::currentWeekStart();
        }

        return $weekStart->gt(self::currentWeekStart()) ? self::currentWeekStart() : $weekStart;
    }

    public static function currentWeekStart(): CarbonImmutable
    {
        return RoomInspectionReportService::normalizeWeekStart(CarbonImmutable::now(config('app.timezone')));
    }

    /**
     * @return Collection<int, Building>
     */
    public function buildingOptions(): Collection
    {
        return Building::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Room>
     */
    public function roomOptions(): Collection
    {
        if ($this->buildingId === null) {
            return collect();
        }

        return Room::query()
            ->where('building_id', $this->buildingId)
            ->where('is_active', true)
            ->orderBy('ordering')
            ->get();
    }

    public function selectedBuildingName(): ?string
    {
        if ($this->buildingId === null) {
            return null;
        }

        return Building::query()->find($this->buildingId)?->name;
    }

    public function selectedRoomName(): ?string
    {
        if ($this->roomId === null) {
            return null;
        }

        return Room::query()->find($this->roomId)?->name;
    }
}
