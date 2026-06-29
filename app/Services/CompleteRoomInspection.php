<?php

namespace App\Services;

use App\Enums\RoomInspectionItemStatus;
use App\Enums\RoomInspectionStatus;
use App\Models\RoomInspection;
use App\Models\User;
use InvalidArgumentException;

class CompleteRoomInspection
{
    public static function complete(RoomInspection $inspection, User $inspector): RoomInspection
    {
        if (! $inspection->isEditable()) {
            throw new InvalidArgumentException('รอบการตรวจนี้ไม่สามารถปิดได้');
        }

        $pendingCount = $inspection->items()
            ->where('status', RoomInspectionItemStatus::Pending)
            ->count();

        if ($pendingCount > 0) {
            throw new InvalidArgumentException('ต้องตรวจครบทุกโต๊ะก่อนปิดรอบ');
        }

        if (! $inspection->areFacilitiesFullyChecked()) {
            throw new InvalidArgumentException('ต้องตรวจสิ่งอำนวยความสะดวกครบก่อนปิดรอบ');
        }

        $inspection->update([
            'status' => RoomInspectionStatus::Completed,
            'completed_at' => now(),
        ]);

        return $inspection->fresh();
    }
}
