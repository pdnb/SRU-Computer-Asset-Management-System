<?php

namespace App\Services;

use App\Models\AgentAppUsageHour;
use App\Models\AgentDevice;
use App\Models\AgentUsageHour;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * รายงานสถิติการใช้งานเครื่องคอมพิวเตอร์จากตารางสรุปรายชั่วโมง
 *
 * อัตราการใช้งาน (utilization) = นาทีที่มีผู้ใช้ในช่วงเวลาเปิดบริการ ÷ (จำนวนเครื่อง × นาทีเปิดบริการทั้งหมดในช่วงที่เลือก)
 */
class UsageReportService
{
    public const DAY_LABELS = [1 => 'จ.', 2 => 'อ.', 3 => 'พ.', 4 => 'พฤ.', 5 => 'ศ.', 6 => 'ส.', 7 => 'อา.'];

    private CarbonImmutable $from;

    private CarbonImmutable $to;

    /** @var Collection<int, object{hour: string, devices: int, powered: int, in_use: int}>|null */
    private ?Collection $hourlyTotals = null;

    public function __construct(
        CarbonInterface $from,
        CarbonInterface $to,
        private ?int $buildingId = null,
        private ?int $roomId = null,
    ) {
        $this->from = CarbonImmutable::instance($from)->startOfDay();
        $this->to = CarbonImmutable::instance($to)->endOfDay();
    }

    public function from(): CarbonImmutable
    {
        return $this->from;
    }

    public function to(): CarbonImmutable
    {
        return $this->to;
    }

    /**
     * @return array{devices: int, powered_hours: float, in_use_hours: float, utilization: float}
     */
    public function summary(): array
    {
        $devices = (int) $this->usageQuery()->distinct()->count('agent_device_id');
        $totals = $this->hourlyTotals();

        $inUseOpening = $totals->filter(fn ($row) => self::isOpeningHour(CarbonImmutable::parse($row->hour)))->sum('in_use');

        return [
            'devices' => $devices,
            'powered_hours' => round($totals->sum('powered') / 60, 1),
            'in_use_hours' => round($totals->sum('in_use') / 60, 1),
            'utilization' => $this->utilization($inUseOpening, $devices),
        ];
    }

    /**
     * @return Collection<int, array{room_id: int|null, room: string, devices: int, powered_hours: float, in_use_hours: float, utilization: float}>
     */
    public function byRoom(): Collection
    {
        $rows = $this->usageQuery()
            ->select('room_id', 'hour', DB::raw('SUM(powered_minutes) as powered'), DB::raw('SUM(in_use_minutes) as in_use'))
            ->groupBy('room_id', 'hour')
            ->get();

        $deviceCounts = $this->usageQuery()
            ->select('room_id', DB::raw('COUNT(DISTINCT agent_device_id) as devices'))
            ->groupBy('room_id')
            ->pluck('devices', 'room_id');

        $rooms = Room::query()->with('building')->whereIn('id', $rows->pluck('room_id')->filter()->unique())->get()->keyBy('id');

        return $rows->groupBy(fn ($row) => (string) $row->room_id)
            ->map(function (Collection $roomRows, string $roomKey) use ($rooms, $deviceCounts) {
                $roomId = $roomKey === '' ? null : (int) $roomKey;
                $room = $roomId ? $rooms->get($roomId) : null;
                $devices = (int) ($deviceCounts[$roomId ?? ''] ?? 0);
                $inUseOpening = $roomRows->filter(fn ($row) => self::isOpeningHour(CarbonImmutable::parse($row->hour)))->sum('in_use');

                return [
                    'room_id' => $roomId,
                    'room' => $room ? "{$room->building->code} / {$room->code} — {$room->name}" : 'ไม่ระบุห้อง',
                    'devices' => $devices,
                    'powered_hours' => round($roomRows->sum('powered') / 60, 1),
                    'in_use_hours' => round($roomRows->sum('in_use') / 60, 1),
                    'utilization' => $this->utilization($inUseOpening, $devices),
                ];
            })
            ->sortByDesc('utilization')
            ->values();
    }

    /**
     * อัตราการใช้งานเฉลี่ย (%) แยกตามวันในสัปดาห์ × ชั่วโมง
     *
     * @return array<int, array<int, float>> [isoDay 1–7][hour 0–23]
     */
    public function heatmap(): array
    {
        $devices = (int) $this->usageQuery()->distinct()->count('agent_device_id');
        $inUse = array_fill(1, 7, array_fill(0, 24, 0));

        foreach ($this->hourlyTotals() as $row) {
            $hour = CarbonImmutable::parse($row->hour);
            $inUse[$hour->dayOfWeekIso][$hour->hour] += (int) $row->in_use;
        }

        $dayOccurrences = array_fill(1, 7, 0);
        for ($day = $this->from; $day->lte($this->to); $day = $day->addDay()) {
            $dayOccurrences[$day->dayOfWeekIso]++;
        }

        $grid = [];
        foreach ($inUse as $isoDay => $hours) {
            foreach ($hours as $hour => $minutes) {
                $capacity = $devices * 60 * $dayOccurrences[$isoDay];
                $grid[$isoDay][$hour] = $capacity > 0 ? round($minutes / $capacity * 100, 1) : 0.0;
            }
        }

        return $grid;
    }

    /**
     * @return Collection<int, array{date: string, powered_hours: float, in_use_hours: float}>
     */
    public function daily(): Collection
    {
        $byDate = $this->hourlyTotals()->groupBy(fn ($row) => CarbonImmutable::parse($row->hour)->toDateString());

        $days = collect();
        for ($day = $this->from; $day->lte($this->to); $day = $day->addDay()) {
            $rows = $byDate->get($day->toDateString(), collect());
            $days->push([
                'date' => $day->toDateString(),
                'powered_hours' => round($rows->sum('powered') / 60, 1),
                'in_use_hours' => round($rows->sum('in_use') / 60, 1),
            ]);
        }

        return $days;
    }

    /**
     * เครื่องที่ถูกใช้น้อยที่สุด รวมเครื่องที่ไม่มีการใช้งานเลยในช่วงที่เลือก
     *
     * @return Collection<int, array{device_id: int, hostname: string|null, asset_code: string|null, powered_hours: float, in_use_hours: float}>
     */
    public function leastUsedDevices(int $limit = 15): Collection
    {
        return $this->deviceTotals()->sortBy('in_use_hours')->take($limit)->values();
    }

    /**
     * @return Collection<int, array{device_id: int, hostname: string|null, asset_code: string|null, powered_hours: float, in_use_hours: float}>
     */
    public function deviceTotals(): Collection
    {
        $sums = $this->usageQuery()
            ->select('agent_device_id', DB::raw('SUM(powered_minutes) as powered'), DB::raw('SUM(in_use_minutes) as in_use'))
            ->groupBy('agent_device_id')
            ->get()
            ->keyBy('agent_device_id');

        $devices = AgentDevice::query()
            ->with('asset')
            ->whereNull('revoked_at')
            ->when($this->roomId || $this->buildingId, fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                ->whereKey($sums->keys())
                ->orWhereHas('asset.deskAsCase', fn (Builder $desk) => $desk->whereIn('room_id', $this->scopedRoomIds()))))
            ->get();

        return $devices->map(fn (AgentDevice $device) => [
            'device_id' => $device->id,
            'hostname' => $device->hostname,
            'asset_code' => $device->asset?->asset_code,
            'powered_hours' => round(($sums[$device->id]->powered ?? 0) / 60, 1),
            'in_use_hours' => round(($sums[$device->id]->in_use ?? 0) / 60, 1),
        ])->values();
    }

    /**
     * @return Collection<int, array{app_key: string, app_name: string, hours: float, devices: int}>
     */
    public function topApps(int $limit = 20): Collection
    {
        return $this->appQuery()
            ->select(
                'app_key',
                DB::raw('MAX(app_name) as app_name'),
                DB::raw('SUM(minutes) as minutes'),
                DB::raw('COUNT(DISTINCT agent_device_id) as devices'),
            )
            ->groupBy('app_key')
            ->orderByDesc('minutes')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'app_key' => $row->app_key,
                'app_name' => $row->app_name,
                'hours' => round($row->minutes / 60, 1),
                'devices' => (int) $row->devices,
            ]);
    }

    /**
     * สถิติของเครื่องเดียว (หน้ารายละเอียดเครื่อง)
     *
     * @return array{powered_hours: float, in_use_hours: float, top_apps: Collection<int, array{app_name: string, hours: float}>}
     */
    public static function forDevice(AgentDevice $device, int $days = 30): array
    {
        $since = now()->subDays($days)->startOfDay();

        $totals = AgentUsageHour::query()
            ->where('agent_device_id', $device->id)
            ->where('hour', '>=', $since)
            ->selectRaw('COALESCE(SUM(powered_minutes), 0) as powered, COALESCE(SUM(in_use_minutes), 0) as in_use')
            ->first();

        $apps = AgentAppUsageHour::query()
            ->where('agent_device_id', $device->id)
            ->where('hour', '>=', $since)
            ->select('app_key', DB::raw('MAX(app_name) as app_name'), DB::raw('SUM(minutes) as minutes'))
            ->groupBy('app_key')
            ->orderByDesc('minutes')
            ->limit(5)
            ->get()
            ->map(fn ($row) => ['app_name' => $row->app_name, 'hours' => round($row->minutes / 60, 1)]);

        return [
            'powered_hours' => round($totals->powered / 60, 1),
            'in_use_hours' => round($totals->in_use / 60, 1),
            'top_apps' => $apps,
        ];
    }

    public static function isOpeningHour(CarbonInterface $hour): bool
    {
        $opening = config('agent.opening_hours');

        return in_array($hour->dayOfWeekIso, $opening['days'], true)
            && $hour->hour >= $opening['start']
            && $hour->hour < $opening['end'];
    }

    /** จำนวนนาทีเปิดบริการทั้งหมดในช่วงวันที่ที่เลือก (ต่อหนึ่งเครื่อง) */
    public function openingMinutes(): int
    {
        $opening = config('agent.opening_hours');
        $hoursPerDay = max(0, $opening['end'] - $opening['start']);
        $minutes = 0;

        for ($day = $this->from; $day->lte($this->to); $day = $day->addDay()) {
            if (in_array($day->dayOfWeekIso, $opening['days'], true)) {
                $minutes += $hoursPerDay * 60;
            }
        }

        return $minutes;
    }

    private function utilization(int|float $inUseOpeningMinutes, int $devices): float
    {
        $capacity = $devices * $this->openingMinutes();

        return $capacity > 0 ? round(min(100, $inUseOpeningMinutes / $capacity * 100), 1) : 0.0;
    }

    /**
     * @return Collection<int, object{hour: string, devices: int, powered: int, in_use: int}>
     */
    private function hourlyTotals(): Collection
    {
        return $this->hourlyTotals ??= $this->usageQuery()
            ->select('hour', DB::raw('SUM(powered_minutes) as powered'), DB::raw('SUM(in_use_minutes) as in_use'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->map(fn ($row) => (object) ['hour' => (string) $row->getRawOriginal('hour'), 'powered' => (int) $row->powered, 'in_use' => (int) $row->in_use]);
    }

    private function usageQuery(): Builder
    {
        return $this->scope(AgentUsageHour::query());
    }

    private function appQuery(): Builder
    {
        return $this->scope(AgentAppUsageHour::query());
    }

    private function scope(Builder $query): Builder
    {
        return $query
            ->whereBetween('hour', [$this->from, $this->to])
            ->when($this->roomId || $this->buildingId, fn (Builder $q) => $q->whereIn('room_id', $this->scopedRoomIds()));
    }

    /**
     * @return list<int>
     */
    private function scopedRoomIds(): array
    {
        if ($this->roomId) {
            return [$this->roomId];
        }

        return Room::query()->where('building_id', $this->buildingId)->pluck('id')->all();
    }
}
