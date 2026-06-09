<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MoveAsset
{
    /**
     * Move an asset to a new desk (or back to storage when $toDesk is null).
     *
     * @throws RuntimeException when the target desk slot is already occupied by another asset.
     */
    public static function move(
        Asset $asset,
        ?Desk $toDesk,
        string $reason,
        User $movedBy,
        ?int $movementRequestId = null,
    ): AssetMovement {
        return DB::transaction(function () use ($asset, $toDesk, $reason, $movedBy, $movementRequestId) {
            $fromDesk = $asset->currentDesk();
            $column = $asset->type->deskForeignKey(); // 'case_asset_id' | 'monitor_asset_id'

            if ($toDesk) {
                $toDesk->refresh();
                $occupant = $toDesk->{$column};

                if ($occupant !== null && $occupant !== $asset->id) {
                    throw new RuntimeException('ช่องนี้ของโต๊ะปลายทางมีครุภัณฑ์อื่นอยู่แล้ว');
                }
            }

            // Clear old desk slot
            if ($fromDesk) {
                $fromDesk->update([$column => null]);
            }

            // Assign to new desk slot
            if ($toDesk) {
                $toDesk->update([$column => $asset->id]);
            }

            return AssetMovement::create([
                'asset_id' => $asset->id,
                'from_desk_id' => $fromDesk?->id,
                'to_desk_id' => $toDesk?->id,
                'reason' => $reason,
                'moved_by' => $movedBy->id,
                'movement_request_id' => $movementRequestId,
                'moved_at' => now(),
            ]);
        });
    }
}
