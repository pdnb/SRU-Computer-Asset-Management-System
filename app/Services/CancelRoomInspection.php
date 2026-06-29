<?php

namespace App\Services;

use App\Enums\RoomInspectionStatus;
use App\Models\RoomInspection;
use App\Models\User;
use InvalidArgumentException;

class CancelRoomInspection
{
    public static function cancel(RoomInspection $inspection, User $admin, ?string $reason = null): RoomInspection
    {
        if (! $admin->isAdmin()) {
            throw new InvalidArgumentException('เฉพาะผู้ดูแลระบบเท่านั้นที่ยกเลิกรอบการตรวจได้');
        }

        if (! $inspection->isEditable()) {
            throw new InvalidArgumentException('รอบการตรวจนี้ไม่สามารถยกเลิกได้');
        }

        $inspection->update([
            'status' => RoomInspectionStatus::Cancelled,
            'cancelled_by' => $admin->id,
            'cancel_reason' => $reason,
        ]);

        return $inspection->fresh();
    }
}
