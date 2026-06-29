<?php

namespace App\Services;

use App\Enums\InspectionFollowupStatus;
use App\Models\RoomInspectionFacilityCheck;
use App\Models\RoomInspectionItemAsset;
use App\Models\User;
use InvalidArgumentException;

class ResolveInspectionFollowup
{
    public static function resolveAsset(RoomInspectionItemAsset $itemAsset, User $admin, string $resolutionNotes): RoomInspectionItemAsset
    {
        if (! $admin->isAdmin()) {
            throw new InvalidArgumentException('เฉพาะผู้ดูแลระบบเท่านั้นที่ปิดรายการติดตามได้');
        }

        if ($itemAsset->followup_status !== InspectionFollowupStatus::Open) {
            throw new InvalidArgumentException('รายการนี้ถูกปิดแล้ว');
        }

        $itemAsset->update([
            'followup_status' => InspectionFollowupStatus::Resolved,
            'resolved_by' => $admin->id,
            'resolved_at' => now(),
            'resolution_notes' => $resolutionNotes,
        ]);

        return $itemAsset->fresh();
    }

    public static function resolveFacility(RoomInspectionFacilityCheck $facilityCheck, User $admin, string $resolutionNotes): RoomInspectionFacilityCheck
    {
        if (! $admin->isAdmin()) {
            throw new InvalidArgumentException('เฉพาะผู้ดูแลระบบเท่านั้นที่ปิดรายการติดตามได้');
        }

        if ($facilityCheck->followup_status !== InspectionFollowupStatus::Open) {
            throw new InvalidArgumentException('รายการนี้ถูกปิดแล้ว');
        }

        $facilityCheck->update([
            'followup_status' => InspectionFollowupStatus::Resolved,
            'resolved_by' => $admin->id,
            'resolved_at' => now(),
            'resolution_notes' => $resolutionNotes,
        ]);

        return $facilityCheck->fresh();
    }

    /**
     * @deprecated Use resolveAsset() instead.
     */
    public static function resolve(RoomInspectionItemAsset $itemAsset, User $admin, string $resolutionNotes): RoomInspectionItemAsset
    {
        return self::resolveAsset($itemAsset, $admin, $resolutionNotes);
    }
}
