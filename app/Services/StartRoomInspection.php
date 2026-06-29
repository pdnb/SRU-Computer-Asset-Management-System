<?php

namespace App\Services;

use App\Enums\InspectionAssetSlot;
use App\Enums\RoomFacility;
use App\Enums\RoomInspectionStatus;
use App\Models\Room;
use App\Models\RoomInspection;
use App\Models\RoomInspectionFacilityCheck;
use App\Models\RoomInspectionItem;
use App\Models\RoomInspectionItemAsset;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StartRoomInspection
{
    public static function start(Room $room, User $inspector): RoomInspection
    {
        $existing = $room->activeInspection();

        if ($existing !== null) {
            self::ensureFacilityChecks($existing);

            return $existing->load(['items.desk', 'items.assets', 'facilityChecks']);
        }

        return DB::transaction(function () use ($room, $inspector) {
            $inspection = RoomInspection::create([
                'room_id' => $room->id,
                'inspector_id' => $inspector->id,
                'status' => RoomInspectionStatus::InProgress,
                'started_at' => now(),
            ]);

            $desks = $room->activeDesks()->with(['caseAsset', 'monitorAsset'])->get();

            foreach ($desks as $desk) {
                $item = RoomInspectionItem::create([
                    'room_inspection_id' => $inspection->id,
                    'desk_id' => $desk->id,
                ]);

                foreach (InspectionAssetSlot::cases() as $slot) {
                    $assetId = $desk->{$slot->deskForeignKey()};

                    RoomInspectionItemAsset::create([
                        'room_inspection_item_id' => $item->id,
                        'slot' => $slot,
                        'asset_id' => $assetId,
                    ]);
                }
            }

            foreach (RoomFacility::cases() as $facility) {
                RoomInspectionFacilityCheck::create([
                    'room_inspection_id' => $inspection->id,
                    'facility' => $facility,
                ]);
            }

            return $inspection->load(['items.desk', 'items.assets', 'facilityChecks']);
        });
    }

    public static function ensureFacilityChecks(RoomInspection $inspection): void
    {
        $existing = $inspection->facilityChecks()
            ->pluck('facility')
            ->map(fn (RoomFacility|string $facility): string => $facility instanceof RoomFacility ? $facility->value : $facility)
            ->all();

        foreach (RoomFacility::cases() as $facility) {
            if (in_array($facility->value, $existing, true)) {
                continue;
            }

            RoomInspectionFacilityCheck::create([
                'room_inspection_id' => $inspection->id,
                'facility' => $facility,
            ]);
        }
    }
}
