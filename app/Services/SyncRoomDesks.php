<?php

namespace App\Services;

use App\Models\Desk;
use App\Models\Room;

class SyncRoomDesks
{
    /**
     * สร้างโต๊ะ 0 (ผู้สอน) ถึง N (ผู้เรียน) ตาม student_desk_count
     */
    public static function sync(Room $room): void
    {
        for ($n = 0; $n <= $room->student_desk_count; $n++) {
            $desk = Desk::query()->firstOrNew([
                'room_id' => $room->id,
                'desk_number' => $n,
            ]);

            if (! $desk->exists) {
                $desk->fill([
                    'label' => $n === 0 ? 'โต๊ะผู้สอน' : null,
                    'is_active' => true,
                ]);
                $desk->save();
            }
        }
    }
}
