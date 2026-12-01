<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\EquipmentMovement;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MoveEquipment
{
    /**
     * ย้ายครุภัณฑ์ไปห้องหรือสถานที่ใหม่ (หรือถอดออกไปคลังเมื่อ $to เป็น null) พร้อมบันทึกประวัติการย้าย
     */
    public static function move(
        Equipment $equipment,
        Room|Location|null $to,
        ?string $reason,
        int|User $movedBy,
    ): EquipmentMovement {
        $movedById = $movedBy instanceof User ? $movedBy->id : $movedBy;

        return DB::transaction(function () use ($equipment, $to, $reason, $movedById) {
            $fromRoomId = $equipment->room_id;
            $fromLocationId = $equipment->location_id;

            $toRoomId = $to instanceof Room ? $to->id : null;
            $toLocationId = $to instanceof Location ? $to->id : null;

            $equipment->update([
                'room_id' => $toRoomId,
                'location_id' => $toLocationId,
            ]);

            return EquipmentMovement::create([
                'equipment_id' => $equipment->id,
                'from_room_id' => $fromRoomId,
                'to_room_id' => $toRoomId,
                'from_location_id' => $fromLocationId,
                'to_location_id' => $toLocationId,
                'reason' => $reason,
                'moved_by' => $movedById,
                'moved_at' => now(),
            ]);
        });
    }
}
