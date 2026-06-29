<?php

namespace App\Services;

use App\Enums\InspectionAssetOutcome;
use App\Enums\InspectionFollowupStatus;
use App\Enums\RepairTicketSource;
use App\Enums\RoomInspectionItemStatus;
use App\Models\Asset;
use App\Models\RoomInspectionItem;
use App\Models\RoomInspectionItemAsset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CompleteInspectionDesk
{
    /**
     * @param  array<string, array{outcome: string, note?: string|null}>  $slotResults  keyed by slot value (case|monitor)
     */
    public static function record(RoomInspectionItem $item, array $slotResults, User $inspector, ?string $notes = null): RoomInspectionItem
    {
        if (! $item->inspection->isEditable()) {
            throw new InvalidArgumentException('รอบการตรวจนี้ไม่สามารถแก้ไขได้');
        }

        return DB::transaction(function () use ($item, $slotResults, $inspector, $notes) {
            $item->load(['assets', 'desk', 'inspection']);

            foreach ($item->assets as $itemAsset) {
                if (! $itemAsset->isApplicable()) {
                    continue;
                }

                $slotKey = $itemAsset->slot->value;

                if (! isset($slotResults[$slotKey])) {
                    throw new InvalidArgumentException("กรุณาระบุผลการตรวจสำหรับ {$itemAsset->slot->label()}");
                }

                $outcome = InspectionAssetOutcome::from($slotResults[$slotKey]['outcome']);
                $note = $slotResults[$slotKey]['note'] ?? null;

                if ($outcome->requiresNote() && blank($note)) {
                    throw new InvalidArgumentException("กรุณาระบุหมายเหตุสำหรับ {$itemAsset->slot->label()} ที่หาย");
                }

                self::applyOutcome($itemAsset, $outcome, $note, $inspector, $item);
            }

            $item->update([
                'status' => RoomInspectionItemStatus::Checked,
                'checked_at' => now(),
                'checked_by' => $inspector->id,
                'notes' => $notes,
            ]);

            return $item->fresh(['assets.asset', 'desk']);
        });
    }

    private static function applyOutcome(
        RoomInspectionItemAsset $itemAsset,
        InspectionAssetOutcome $outcome,
        ?string $note,
        User $inspector,
        RoomInspectionItem $item,
    ): void {
        $updates = [
            'outcome' => $outcome,
            'note' => $note,
        ];

        if ($outcome->createsRepairTicket() && $itemAsset->asset_id !== null) {
            $asset = Asset::find($itemAsset->asset_id);

            if ($asset !== null) {
                $symptom = $note ?: 'พบชำรุดระหว่างตรวจเช็คห้อง';

                $ticket = CreateRepairTicket::create(
                    asset: $asset,
                    symptom: $symptom,
                    source: RepairTicketSource::RoomInspection,
                    desk: $item->desk,
                    reportedBy: $inspector->id,
                );

                if ($ticket !== null) {
                    $updates['repair_ticket_id'] = $ticket->id;
                }
            }
        }

        if ($outcome->isFollowup()) {
            $updates['followup_status'] = InspectionFollowupStatus::Open;
            $updates['resolved_by'] = null;
            $updates['resolved_at'] = null;
            $updates['resolution_notes'] = null;
        } else {
            $updates['followup_status'] = null;
        }

        $itemAsset->update($updates);
    }
}
