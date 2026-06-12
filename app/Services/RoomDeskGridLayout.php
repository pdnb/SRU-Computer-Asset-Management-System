<?php

namespace App\Services;

use App\Models\Desk;
use App\Models\Room;
use Illuminate\Support\Collection;

class RoomDeskGridLayout
{
    /** จำนวนโต๊ะต่อแถวในส่วนผู้เรียน */
    public const STUDENT_COLUMNS = 6;

    /**
     * คืนโครงสร้างผังห้อง:
     *   instructor => Desk|null   (desk_number 0)
     *   students   => Collection  (desk_number 1..N เรียงจากน้อยไปมาก)
     *
     * @return array{instructor: Desk|null, students: Collection<int, Desk>}
     */
    public static function forRoom(Room $room): array
    {
        $desks = $room->activeDesks()->with(['caseAsset', 'monitorAsset'])->get();

        return [
            'instructor' => $desks->firstWhere('desk_number', 0),
            'students'   => $desks->where('desk_number', '>', 0)->sortBy('desk_number')->values(),
        ];
    }

    /**
     * สรุปจำนวนโต๊ะแต่ละสี (green/yellow/red/gray) จาก collection ที่ได้จาก forRoom
     *
     * @param  Collection<int, Desk>  $desks
     * @return array{green: int, yellow: int, red: int, gray: int}
     */
    public static function summaryCounts(Collection $desks): array
    {
        $counts = ['green' => 0, 'yellow' => 0, 'red' => 0, 'gray' => 0];

        foreach ($desks as $desk) {
            $color = $desk->aggregateTrafficLightColor();
            $counts[$color] = ($counts[$color] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * สรุปจำนวนช่องเคส/หน้าจอแต่ละสี (green/yellow/red/gray) แยกตามประเภท
     *
     * @param  Collection<int, Desk>  $desks
     * @return array{
     *     case: array{green: int, yellow: int, red: int, gray: int},
     *     monitor: array{green: int, yellow: int, red: int, gray: int},
     * }
     */
    public static function assetSlotSummaryCounts(Collection $desks): array
    {
        $counts = [
            'case' => ['green' => 0, 'yellow' => 0, 'red' => 0, 'gray' => 0],
            'monitor' => ['green' => 0, 'yellow' => 0, 'red' => 0, 'gray' => 0],
        ];

        foreach ($desks as $desk) {
            foreach (['case' => $desk->caseAsset, 'monitor' => $desk->monitorAsset] as $slot => $asset) {
                $color = $asset ? $asset->status->trafficLightColor() : 'gray';
                $counts[$slot][$color]++;
            }
        }

        return $counts;
    }

    /**
     * แบ่งโต๊ะผู้เรียนเป็น rows สำหรับ rendering
     *
     * @param  Collection<int, Desk>  $students
     * @return Collection<int, Collection<int, Desk>>
     */
    public static function chunkStudents(Collection $students): Collection
    {
        return $students->chunk(self::STUDENT_COLUMNS)->values();
    }
}
