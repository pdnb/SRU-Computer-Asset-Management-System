<?php

namespace App\Services;

use App\Enums\FacilityCleanlinessOutcome;
use App\Enums\FacilityEquipmentOutcome;
use App\Enums\InspectionFollowupStatus;
use App\Enums\RoomFacility;
use App\Models\RoomInspection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordFacilityChecks
{
    /**
     * @param  array<string, array{outcome: string, note?: string|null}>  $facilityResults  keyed by facility value
     */
    public static function record(RoomInspection $inspection, array $facilityResults, User $inspector): RoomInspection
    {
        if (! $inspection->isEditable()) {
            throw new InvalidArgumentException('รอบการตรวจนี้ไม่สามารถแก้ไขได้');
        }

        if (! $inspection->isFullyChecked()) {
            throw new InvalidArgumentException('ต้องตรวจโต๊ะครบก่อนบันทึกสิ่งอำนวยความสะดวก');
        }

        return DB::transaction(function () use ($inspection, $facilityResults, $inspector) {
            StartRoomInspection::ensureFacilityChecks($inspection);
            $inspection->load('facilityChecks');

            foreach (RoomFacility::cases() as $facility) {
                $key = $facility->value;

                if (! isset($facilityResults[$key])) {
                    throw new InvalidArgumentException("กรุณาระบุผลการตรวจสำหรับ{$facility->label()}");
                }

                $outcomeValue = $facilityResults[$key]['outcome'];
                $note = $facilityResults[$key]['note'] ?? null;

                if ($facility->isEquipment()) {
                    $outcome = FacilityEquipmentOutcome::from($outcomeValue);
                } else {
                    $outcome = FacilityCleanlinessOutcome::from($outcomeValue);
                }

                if ($outcome->requiresNote() && blank($note)) {
                    throw new InvalidArgumentException("กรุณาระบุหมายเหตุสำหรับ{$facility->label()}");
                }

                $check = $inspection->facilityChecks->first(
                    fn ($row): bool => $row->facility->value === $facility->value,
                );

                if ($check === null) {
                    throw new InvalidArgumentException("ไม่พบรายการตรวจสำหรับ{$facility->label()}");
                }

                $updates = [
                    'outcome' => $outcome->value,
                    'note' => $note,
                    'checked_at' => now(),
                    'checked_by' => $inspector->id,
                ];

                if ($outcome->opensFollowup()) {
                    $updates['followup_status'] = InspectionFollowupStatus::Open;
                    $updates['resolved_by'] = null;
                    $updates['resolved_at'] = null;
                    $updates['resolution_notes'] = null;
                } else {
                    $updates['followup_status'] = null;
                }

                $check->update($updates);
            }

            return $inspection->fresh(['facilityChecks.checker']);
        });
    }
}
