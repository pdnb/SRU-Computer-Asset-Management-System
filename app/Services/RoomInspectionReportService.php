<?php

namespace App\Services;

use App\Enums\FacilityCleanlinessOutcome;
use App\Enums\FacilityEquipmentOutcome;
use App\Enums\InspectionAssetOutcome;
use App\Enums\InspectionAssetSlot;
use App\Enums\InspectionFollowupStatus;
use App\Enums\RoomFacility;
use App\Enums\RoomInspectionStatus;
use App\Models\Building;
use App\Models\Room;
use App\Models\RoomInspection;
use App\Models\RoomInspectionFacilityCheck;
use App\Models\RoomInspectionItemAsset;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Builds the weekly (Monday–Sunday) room inspection summary.
 *
 * Outcome and issue figures only count completed inspections, so cancelled or
 * unfinished sessions never inflate the numbers.
 */
class RoomInspectionReportService
{
    public const DISCREPANCY_LIMIT = 200;

    private const THAI_MONTH_ABBREVIATIONS = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.', 5 => 'พ.ค.', 6 => 'มิ.ย.',
        7 => 'ก.ค.', 8 => 'ส.ค.', 9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
    ];

    private const THAI_DAY_NAMES = [
        1 => 'จันทร์', 2 => 'อังคาร', 3 => 'พุธ', 4 => 'พฤหัสบดี', 5 => 'ศุกร์', 6 => 'เสาร์', 7 => 'อาทิตย์',
    ];

    private CarbonImmutable $weekStart;

    private CarbonImmutable $weekEnd;

    /** @var Collection<int, RoomInspection>|null */
    private ?Collection $weekInspections = null;

    /** @var Collection<int, array{damaged: int, missing: int, facilityIssues: int, openFollowups: int}>|null */
    private ?Collection $issueStats = null;

    /** @var Collection<int, Room>|null */
    private ?Collection $scopedRooms = null;

    public function __construct(
        CarbonImmutable $weekStart,
        private ?int $buildingId = null,
        private ?int $roomId = null,
    ) {
        $this->weekStart = self::normalizeWeekStart($weekStart);
        $this->weekEnd = $this->weekStart->endOfWeek(CarbonInterface::SUNDAY);
    }

    public static function normalizeWeekStart(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date->format('Y-m-d'), config('app.timezone'))
            ->startOfWeek(CarbonInterface::MONDAY);
    }

    public function weekStart(): CarbonImmutable
    {
        return $this->weekStart;
    }

    public function weekEnd(): CarbonImmutable
    {
        return $this->weekEnd;
    }

    /**
     * @return array{total: int, completed: int, inProgress: int, cancelled: int, roomsInspected: int, roomsInScope: int, coveragePercent: float, issues: int}
     */
    public function summary(): array
    {
        return $this->summaryFor($this->weekInspections(), $this->issueStats());
    }

    /**
     * @return array{total: int, completed: int, inProgress: int, cancelled: int, roomsInspected: int, roomsInScope: int, coveragePercent: float, issues: int}
     */
    public function previousWeekSummary(): array
    {
        $inspections = $this->inspectionsBetween(
            $this->weekStart->subWeek(),
            $this->weekEnd->subWeek(),
        );

        return $this->summaryFor($inspections, $this->issueStatsFor($inspections));
    }

    /**
     * @return list<array{date: CarbonImmutable, dayName: string, total: int, completed: int, issues: int}>
     */
    public function dailyBreakdown(): array
    {
        $issueStats = $this->issueStats();
        $byDate = $this->weekInspections()
            ->groupBy(fn (RoomInspection $inspection): string => $inspection->started_at->format('Y-m-d'));

        $days = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $this->weekStart->addDays($offset);
            $inspections = $byDate->get($date->format('Y-m-d'), collect());
            $completed = $inspections->filter(fn (RoomInspection $inspection): bool => $inspection->status === RoomInspectionStatus::Completed);

            $days[] = [
                'date' => $date,
                'dayName' => self::THAI_DAY_NAMES[$date->isoWeekday()],
                'total' => $inspections->count(),
                'completed' => $completed->count(),
                'issues' => $completed->sum(fn (RoomInspection $inspection): int => $this->issueTotal($issueStats->get($inspection->id))),
            ];
        }

        return $days;
    }

    /**
     * @return array<string, array{label: string, ok: int, damaged: int, missing: int, total: int}>
     */
    public function assetOutcomeCounts(): array
    {
        $counts = [];

        foreach (InspectionAssetSlot::cases() as $slot) {
            $counts[$slot->value] = ['label' => $slot->label(), 'ok' => 0, 'damaged' => 0, 'missing' => 0, 'total' => 0];
        }

        $rows = RoomInspectionItemAsset::query()
            ->join('room_inspection_items', 'room_inspection_items.id', '=', 'room_inspection_item_assets.room_inspection_item_id')
            ->whereIn('room_inspection_items.room_inspection_id', $this->completedInspectionIds())
            ->whereNotNull('room_inspection_item_assets.outcome')
            ->groupBy('room_inspection_item_assets.slot', 'room_inspection_item_assets.outcome')
            ->selectRaw('room_inspection_item_assets.slot as slot, room_inspection_item_assets.outcome as outcome, count(*) as aggregate')
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            if (! isset($counts[$row->slot]) || ! in_array($row->outcome, ['ok', 'damaged', 'missing'], true)) {
                continue;
            }

            $counts[$row->slot][$row->outcome] += (int) $row->aggregate;
            $counts[$row->slot]['total'] += (int) $row->aggregate;
        }

        return $counts;
    }

    /**
     * @return list<array{facility: RoomFacility, label: string, outcomes: array<string, int>, checked: int, issues: int}>
     */
    public function facilityOutcomeCounts(): array
    {
        $rows = RoomInspectionFacilityCheck::query()
            ->whereIn('room_inspection_id', $this->completedInspectionIds())
            ->whereNotNull('outcome')
            ->groupBy('facility', 'outcome')
            ->selectRaw('facility, outcome, count(*) as aggregate')
            ->toBase()
            ->get()
            ->groupBy('facility');

        $issueOutcomes = self::facilityIssueOutcomes();

        return collect(RoomFacility::cases())
            ->map(function (RoomFacility $facility) use ($rows, $issueOutcomes): array {
                $outcomeLabels = $facility->isEquipment()
                    ? FacilityEquipmentOutcome::labels()
                    : FacilityCleanlinessOutcome::labels();

                $facilityRows = $rows->get($facility->value, collect())->keyBy('outcome');
                $outcomes = [];
                $issues = 0;

                foreach ($outcomeLabels as $value => $label) {
                    $count = (int) ($facilityRows->get($value)?->aggregate ?? 0);
                    $outcomes[$label] = $count;

                    if (in_array($value, $issueOutcomes, true)) {
                        $issues += $count;
                    }
                }

                return [
                    'facility' => $facility,
                    'label' => $facility->label(),
                    'outcomes' => $outcomes,
                    'checked' => array_sum($outcomes),
                    'issues' => $issues,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, array{room: Room, inspectionCount: int, completedCount: int, lastCompleted: RoomInspection|null, damaged: int, missing: int, facilityIssues: int, openFollowups: int}>
     */
    public function roomRows(): Collection
    {
        $issueStats = $this->issueStats();
        $inspectionsByRoom = $this->weekInspections()->groupBy('room_id');

        $rooms = $this->scopedRooms();
        $extraRoomIds = $inspectionsByRoom->keys()->diff($rooms->pluck('id'));

        if ($extraRoomIds->isNotEmpty()) {
            $rooms = $rooms->concat(
                Room::query()
                    ->with(['building', 'inspector:id,name'])
                    ->whereIn('id', $extraRoomIds)
                    ->orderBy('ordering')
                    ->get()
            );
        }

        return $rooms
            ->map(function (Room $room) use ($inspectionsByRoom, $issueStats): array {
                $inspections = $inspectionsByRoom->get($room->id, collect());
                $completed = $inspections
                    ->filter(fn (RoomInspection $inspection): bool => $inspection->status === RoomInspectionStatus::Completed)
                    ->sortByDesc('completed_at');

                $totals = ['damaged' => 0, 'missing' => 0, 'facilityIssues' => 0, 'openFollowups' => 0];

                foreach ($completed as $inspection) {
                    foreach ($issueStats->get($inspection->id, []) as $key => $value) {
                        $totals[$key] += $value;
                    }
                }

                return [
                    'room' => $room,
                    'inspectionCount' => $inspections
                        ->reject(fn (RoomInspection $inspection): bool => $inspection->status === RoomInspectionStatus::Cancelled)
                        ->count(),
                    'completedCount' => $completed->count(),
                    'lastCompleted' => $completed->first(),
                    ...$totals,
                ];
            })
            ->sortBy([
                fn (array $a, array $b): int => ($b['damaged'] + $b['missing'] + $b['facilityIssues'])
                    <=> ($a['damaged'] + $a['missing'] + $a['facilityIssues']),
                fn (array $a, array $b): int => ($a['room']->building?->name ?? '') <=> ($b['room']->building?->name ?? ''),
                fn (array $a, array $b): int => $a['room']->ordering <=> $b['room']->ordering,
            ])
            ->values();
    }

    /**
     * @return Collection<int, Room>
     */
    public function uninspectedRooms(): Collection
    {
        $inspectedRoomIds = $this->weekInspections()
            ->filter(fn (RoomInspection $inspection): bool => $inspection->status === RoomInspectionStatus::Completed)
            ->pluck('room_id')
            ->unique();

        return $this->scopedRooms()
            ->reject(fn (Room $room): bool => $inspectedRoomIds->contains($room->id))
            ->values();
    }

    /**
     * @return Collection<int, array{date: CarbonInterface, room: string, building: string, location: string, assetCode: string|null, outcome: string, severity: string, note: string|null, followup: string|null, inspectionId: int}>
     */
    public function discrepancies(): Collection
    {
        $inspectionIds = $this->completedInspectionIds();

        $assetIssues = RoomInspectionItemAsset::query()
            ->whereHas('item', fn (Builder $query) => $query->whereIn('room_inspection_id', $inspectionIds))
            ->whereIn('outcome', [InspectionAssetOutcome::Damaged, InspectionAssetOutcome::Missing])
            ->with(['asset', 'item.desk', 'item.inspection.room.building'])
            ->limit(self::DISCREPANCY_LIMIT)
            ->get()
            ->map(function (RoomInspectionItemAsset $assetCheck): array {
                $inspection = $assetCheck->item->inspection;
                $desk = $assetCheck->item->desk;

                return [
                    'date' => $assetCheck->item->checked_at ?? $inspection->completed_at,
                    'room' => $inspection->room?->name ?? '—',
                    'building' => $inspection->room?->building?->name ?? '—',
                    'location' => ($desk?->displayLabel() ?? 'โต๊ะ').' · '.$assetCheck->slot->label(),
                    'assetCode' => $assetCheck->asset?->asset_code,
                    'outcome' => $assetCheck->outcome->label(),
                    'severity' => $assetCheck->outcome === InspectionAssetOutcome::Missing ? 'danger' : 'warning',
                    'note' => $assetCheck->note,
                    'followup' => $assetCheck->followup_status?->label(),
                    'inspectionId' => $inspection->id,
                ];
            });

        $facilityIssues = RoomInspectionFacilityCheck::query()
            ->whereIn('room_inspection_id', $inspectionIds)
            ->whereIn('outcome', self::facilityIssueOutcomes())
            ->with('inspection.room.building')
            ->limit(self::DISCREPANCY_LIMIT)
            ->get()
            ->map(fn (RoomInspectionFacilityCheck $check): array => [
                'date' => $check->checked_at ?? $check->inspection->completed_at,
                'room' => $check->inspection->room?->name ?? '—',
                'building' => $check->inspection->room?->building?->name ?? '—',
                'location' => $check->facility->label(),
                'assetCode' => null,
                'outcome' => $check->outcomeLabel(),
                'severity' => $check->facility->isEquipment() ? 'warning' : 'info',
                'note' => $check->note,
                'followup' => $check->followup_status?->label(),
                'inspectionId' => $check->room_inspection_id,
            ]);

        return $assetIssues
            ->concat($facilityIssues)
            ->sortByDesc(fn (array $row): int => $row['date']?->getTimestamp() ?? 0)
            ->take(self::DISCREPANCY_LIMIT)
            ->values();
    }

    public function weekNumber(): int
    {
        return $this->weekStart->isoWeek();
    }

    public function weekLabel(): string
    {
        return 'สัปดาห์ที่ '.$this->weekNumber().' · '.$this->dateRangeLabel();
    }

    public function dateRangeLabel(): string
    {
        $start = $this->weekStart;
        $end = $this->weekEnd;

        if ($start->year !== $end->year) {
            return self::thaiShortDate($start).' – '.self::thaiShortDate($end);
        }

        if ($start->month !== $end->month) {
            return $start->day.' '.self::THAI_MONTH_ABBREVIATIONS[$start->month].' – '.self::thaiShortDate($end);
        }

        return $start->day.'–'.self::thaiShortDate($end);
    }

    public static function thaiShortDate(CarbonInterface $date): string
    {
        return $date->day.' '.self::THAI_MONTH_ABBREVIATIONS[$date->month].' '.($date->year + 543);
    }

    public function scopeLabel(): string
    {
        if ($this->roomId !== null) {
            $room = Room::with('building')->find($this->roomId);

            if ($room !== null) {
                return "{$room->building->name} / {$room->name}";
            }
        }

        if ($this->buildingId !== null) {
            $building = Building::find($this->buildingId);

            if ($building !== null) {
                return $building->name;
            }
        }

        return 'ทั้งหมด';
    }

    /**
     * @return list<string>
     */
    public static function facilityIssueOutcomes(): array
    {
        return [
            ...collect(FacilityEquipmentOutcome::cases())->filter->opensFollowup()->map->value->values()->all(),
            ...collect(FacilityCleanlinessOutcome::cases())->filter->opensFollowup()->map->value->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, RoomInspection>  $inspections
     * @param  Collection<int, array{damaged: int, missing: int, facilityIssues: int, openFollowups: int}>  $issueStats
     * @return array{total: int, completed: int, inProgress: int, cancelled: int, roomsInspected: int, roomsInScope: int, coveragePercent: float, issues: int}
     */
    private function summaryFor(Collection $inspections, Collection $issueStats): array
    {
        $completed = $inspections->filter(fn (RoomInspection $inspection): bool => $inspection->status === RoomInspectionStatus::Completed);
        $roomsInspected = $completed->pluck('room_id')->unique()->count();
        $roomsInScope = $this->scopedRooms()->count();

        return [
            'total' => $inspections->count(),
            'completed' => $completed->count(),
            'inProgress' => $inspections->filter(fn (RoomInspection $inspection): bool => $inspection->status === RoomInspectionStatus::InProgress)->count(),
            'cancelled' => $inspections->filter(fn (RoomInspection $inspection): bool => $inspection->status === RoomInspectionStatus::Cancelled)->count(),
            'roomsInspected' => $roomsInspected,
            'roomsInScope' => $roomsInScope,
            'coveragePercent' => $roomsInScope > 0 ? round(min($roomsInspected, $roomsInScope) / $roomsInScope * 100, 1) : 0.0,
            'issues' => $completed->sum(fn (RoomInspection $inspection): int => $this->issueTotal($issueStats->get($inspection->id))),
        ];
    }

    /**
     * @param  array{damaged: int, missing: int, facilityIssues: int, openFollowups: int}|null  $stats
     */
    private function issueTotal(?array $stats): int
    {
        if ($stats === null) {
            return 0;
        }

        return $stats['damaged'] + $stats['missing'] + $stats['facilityIssues'];
    }

    /**
     * @return Collection<int, RoomInspection>
     */
    private function weekInspections(): Collection
    {
        return $this->weekInspections ??= $this->inspectionsBetween($this->weekStart, $this->weekEnd);
    }

    /**
     * @return Collection<int, RoomInspection>
     */
    private function inspectionsBetween(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return RoomInspection::query()
            ->select(['id', 'room_id', 'inspector_id', 'status', 'started_at', 'completed_at'])
            ->whereBetween('started_at', [$from, $to])
            ->when($this->roomId, fn (Builder $query) => $query->where('room_id', $this->roomId))
            ->when(
                $this->roomId === null && $this->buildingId !== null,
                fn (Builder $query) => $query->whereHas('room', fn (Builder $roomQuery) => $roomQuery->where('building_id', $this->buildingId)),
            )
            ->with('inspector:id,name')
            ->orderBy('started_at')
            ->get();
    }

    /**
     * @return list<int>
     */
    private function completedInspectionIds(): array
    {
        return $this->weekInspections()
            ->filter(fn (RoomInspection $inspection): bool => $inspection->status === RoomInspectionStatus::Completed)
            ->pluck('id')
            ->all();
    }

    /**
     * @return Collection<int, array{damaged: int, missing: int, facilityIssues: int, openFollowups: int}>
     */
    private function issueStats(): Collection
    {
        return $this->issueStats ??= $this->issueStatsFor($this->weekInspections());
    }

    /**
     * Issue counts keyed by inspection id, for completed inspections only.
     *
     * @param  Collection<int, RoomInspection>  $inspections
     * @return Collection<int, array{damaged: int, missing: int, facilityIssues: int, openFollowups: int}>
     */
    private function issueStatsFor(Collection $inspections): Collection
    {
        $inspectionIds = $inspections
            ->filter(fn (RoomInspection $inspection): bool => $inspection->status === RoomInspectionStatus::Completed)
            ->pluck('id')
            ->all();

        if ($inspectionIds === []) {
            return collect();
        }

        $open = InspectionFollowupStatus::Open->value;

        $assetRows = RoomInspectionItemAsset::query()
            ->join('room_inspection_items', 'room_inspection_items.id', '=', 'room_inspection_item_assets.room_inspection_item_id')
            ->whereIn('room_inspection_items.room_inspection_id', $inspectionIds)
            ->groupBy('room_inspection_items.room_inspection_id')
            ->selectRaw(
                'room_inspection_items.room_inspection_id as inspection_id, '
                .'sum(case when room_inspection_item_assets.outcome = ? then 1 else 0 end) as damaged, '
                .'sum(case when room_inspection_item_assets.outcome = ? then 1 else 0 end) as missing, '
                .'sum(case when room_inspection_item_assets.outcome = ? and room_inspection_item_assets.followup_status = ? then 1 else 0 end) as open_followups',
                [InspectionAssetOutcome::Damaged->value, InspectionAssetOutcome::Missing->value, InspectionAssetOutcome::Missing->value, $open],
            )
            ->toBase()
            ->get()
            ->keyBy('inspection_id');

        $issueOutcomes = self::facilityIssueOutcomes();
        $placeholders = implode(', ', array_fill(0, count($issueOutcomes), '?'));

        $facilityRows = RoomInspectionFacilityCheck::query()
            ->whereIn('room_inspection_id', $inspectionIds)
            ->groupBy('room_inspection_id')
            ->selectRaw(
                'room_inspection_id as inspection_id, '
                ."sum(case when outcome in ({$placeholders}) then 1 else 0 end) as issues, "
                .'sum(case when followup_status = ? then 1 else 0 end) as open_followups',
                [...$issueOutcomes, $open],
            )
            ->toBase()
            ->get()
            ->keyBy('inspection_id');

        return collect($inspectionIds)->mapWithKeys(function (int $inspectionId) use ($assetRows, $facilityRows): array {
            $asset = $assetRows->get($inspectionId);
            $facility = $facilityRows->get($inspectionId);

            return [$inspectionId => [
                'damaged' => (int) ($asset->damaged ?? 0),
                'missing' => (int) ($asset->missing ?? 0),
                'facilityIssues' => (int) ($facility->issues ?? 0),
                'openFollowups' => (int) ($asset->open_followups ?? 0) + (int) ($facility->open_followups ?? 0),
            ]];
        });
    }

    /**
     * @return Collection<int, Room>
     */
    private function scopedRooms(): Collection
    {
        return $this->scopedRooms ??= Room::query()
            ->where('is_active', true)
            ->when($this->buildingId, fn (Builder $query) => $query->where('building_id', $this->buildingId))
            ->when($this->roomId, fn (Builder $query) => $query->where('id', $this->roomId))
            ->with(['building', 'inspector:id,name'])
            ->orderBy('building_id')
            ->orderBy('ordering')
            ->get();
    }
}
