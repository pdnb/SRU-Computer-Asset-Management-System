<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Desk;
use App\Models\Room;
use Illuminate\Support\Collection;

class DeskReadinessReportService
{
    public function __construct(
        private ?int $buildingId = null,
        private ?int $roomId = null,
    ) {}

    /**
     * @return array{green: int, yellow: int, red: int, gray: int, total: int, readinessPercent: float}
     */
    public function deskCounts(): array
    {
        $counts = ['green' => 0, 'yellow' => 0, 'red' => 0, 'gray' => 0];

        $this->scopedRooms()->each(function (Room $room) use (&$counts): void {
            $roomCounts = RoomDeskGridLayout::summaryCounts($room->activeDesks);

            foreach ($roomCounts as $color => $count) {
                $counts[$color] += $count;
            }
        });

        $total = array_sum($counts);
        $readinessPercent = $total > 0
            ? round(($counts['green'] / $total) * 100, 1)
            : 0.0;

        return [
            ...$counts,
            'total' => $total,
            'readinessPercent' => $readinessPercent,
        ];
    }

    /**
     * @return array{
     *     case: array{green: int, yellow: int, red: int, gray: int, total: int, readinessPercent: float},
     *     monitor: array{green: int, yellow: int, red: int, gray: int, total: int, readinessPercent: float},
     * }
     */
    public function assetSlotCounts(): array
    {
        $counts = [
            'case' => ['green' => 0, 'yellow' => 0, 'red' => 0, 'gray' => 0],
            'monitor' => ['green' => 0, 'yellow' => 0, 'red' => 0, 'gray' => 0],
        ];

        $this->scopedRooms()->each(function (Room $room) use (&$counts): void {
            $slotCounts = RoomDeskGridLayout::assetSlotSummaryCounts($room->activeDesks);

            foreach (['case', 'monitor'] as $slot) {
                foreach ($slotCounts[$slot] as $color => $count) {
                    $counts[$slot][$color] += $count;
                }
            }
        });

        return [
            'case' => $this->withSlotTotals($counts['case']),
            'monitor' => $this->withSlotTotals($counts['monitor']),
        ];
    }

    /**
     * @return Collection<int, Room>
     */
    public function rooms(): Collection
    {
        return $this->scopedRooms()
            ->map(function (Room $room): Room {
                $counts = RoomDeskGridLayout::summaryCounts($room->activeDesks);
                $room->setAttribute('desk_counts', $counts);
                $room->setAttribute('attention_score', ($counts['red'] * 100) + $counts['yellow']);

                return $room;
            })
            ->sort(function (Room $a, Room $b): int {
                if ($a->attention_score !== $b->attention_score) {
                    return $b->attention_score <=> $a->attention_score;
                }

                $buildingCompare = ($a->building->name ?? '') <=> ($b->building->name ?? '');

                if ($buildingCompare !== 0) {
                    return $buildingCompare;
                }

                return $a->ordering <=> $b->ordering;
            })
            ->values();
    }

    /**
     * @return array{room: Room, instructor: Desk|null, rows: Collection<int, Collection<int, Desk>>}|null
     */
    public function deskGrid(): ?array
    {
        if ($this->roomId === null) {
            return null;
        }

        $room = Room::query()
            ->with(['building', 'activeDesks.caseAsset', 'activeDesks.monitorAsset'])
            ->where('is_active', true)
            ->find($this->roomId);

        if ($room === null) {
            return null;
        }

        $layout = RoomDeskGridLayout::forRoom($room);

        return [
            'room' => $room,
            'instructor' => $layout['instructor'],
            'rows' => RoomDeskGridLayout::chunkStudents($layout['students']),
        ];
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
     * @param  array{green: int, yellow: int, red: int, gray: int}  $counts
     * @return array{green: int, yellow: int, red: int, gray: int, total: int, readinessPercent: float}
     */
    private function withSlotTotals(array $counts): array
    {
        $total = array_sum($counts);
        $readinessPercent = $total > 0
            ? round(($counts['green'] / $total) * 100, 1)
            : 0.0;

        return [
            ...$counts,
            'total' => $total,
            'readinessPercent' => $readinessPercent,
        ];
    }

    /**
     * @return Collection<int, Room>
     */
    private function scopedRooms(): Collection
    {
        return Room::query()
            ->where('is_active', true)
            ->when($this->buildingId, fn ($query) => $query->where('building_id', $this->buildingId))
            ->when($this->roomId, fn ($query) => $query->where('id', $this->roomId))
            ->with(['building', 'activeDesks.caseAsset', 'activeDesks.monitorAsset'])
            ->orderBy('ordering')
            ->get();
    }
}
