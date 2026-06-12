<?php

namespace App\Filament\Pages;

use App\Models\Building;
use App\Models\Desk;
use App\Models\Room;
use App\Services\DeskReadinessReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use UnitEnum;

class DeskReadinessReport extends Page
{
    protected static ?string $navigationLabel = 'ความพร้อมโต๊ะ/ห้อง';

    protected static ?string $title = 'รายงานความพร้อมโต๊ะ/ห้อง';

    protected static string|UnitEnum|null $navigationGroup = 'รายงาน';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?string $slug = 'desk-readiness-report';

    protected string $view = 'filament.pages.desk-readiness-report';

    public ?int $buildingId = null;

    public ?int $roomId = null;

    public function updatedBuildingId(mixed $value): void
    {
        $this->buildingId = filled($value) ? (int) $value : null;
        $this->roomId = null;
    }

    public function updatedRoomId(mixed $value): void
    {
        $this->roomId = filled($value) ? (int) $value : null;
    }

    public function clearFilters(): void
    {
        $this->buildingId = null;
        $this->roomId = null;
    }

    public function filterForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('ขอบเขตรายงาน')
                    ->description('กรองตามอาคารและห้อง — อัปเดตรายงานทันทีเมื่อเลือก')
                    ->icon(Heroicon::OutlinedFunnel)
                    ->iconColor('primary')
                    ->compact()
                    ->headerActions([
                        Action::make('clearFilters')
                            ->label('ล้างตัวกรอง')
                            ->icon(Heroicon::OutlinedXMark)
                            ->color('gray')
                            ->size('sm')
                            ->visible(fn (): bool => $this->buildingId !== null || $this->roomId !== null)
                            ->action(fn () => $this->clearFilters()),
                    ])
                    ->schema([
                        Grid::make()
                            ->schema([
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
                            ->columns(['default' => 1, 'md' => 2]),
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
        return 'รายงานความพร้อมโต๊ะ/ห้อง';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('admin.reports.desk-readiness.pdf', array_filter([
                    'building_id' => $this->buildingId,
                    'room_id' => $this->roomId,
                ])))
                ->openUrlInNewTab(),
        ];
    }

    /**
     * @return array{green: int, yellow: int, red: int, gray: int, total: int, readinessPercent: float}
     */
    public function deskCounts(): array
    {
        return $this->reportService()->deskCounts();
    }

    /**
     * @return array{
     *     case: array{green: int, yellow: int, red: int, gray: int, total: int, readinessPercent: float},
     *     monitor: array{green: int, yellow: int, red: int, gray: int, total: int, readinessPercent: float},
     * }
     */
    public function assetSlotCounts(): array
    {
        return $this->reportService()->assetSlotCounts();
    }

    /**
     * @return Collection<int, Room>
     */
    public function reportRooms(): Collection
    {
        return $this->reportService()->rooms();
    }

    /**
     * @return array{room: Room, instructor: Desk|null, rows: Collection}|null
     */
    public function deskGrid(): ?array
    {
        return $this->reportService()->deskGrid();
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

    private function reportService(): DeskReadinessReportService
    {
        return new DeskReadinessReportService($this->buildingId, $this->roomId);
    }
}
