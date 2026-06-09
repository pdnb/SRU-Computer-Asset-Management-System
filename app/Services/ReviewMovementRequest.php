<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Models\MovementRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReviewMovementRequest
{
    public static function approve(MovementRequest $request, User $approver, ?string $note = null): void
    {
        if (! $request->status->isPending()) {
            throw new RuntimeException('คำขอนี้ไม่อยู่ในสถานะรออนุมัติ');
        }

        DB::transaction(function () use ($request, $approver, $note): void {
            $request->loadMissing(['asset', 'toDesk']);

            MoveAsset::move(
                asset: $request->asset,
                toDesk: $request->toDesk,
                reason: $request->reason,
                movedBy: $approver,
                movementRequestId: $request->id,
            );

            $request->update([
                'status' => ApprovalStatus::Approved,
                'approved_by' => $approver->id,
                'review_note' => $note,
                'reviewed_at' => now(),
            ]);
        });
    }

    public static function reject(MovementRequest $request, User $approver, ?string $note = null): void
    {
        if (! $request->status->isPending()) {
            throw new RuntimeException('คำขอนี้ไม่อยู่ในสถานะรออนุมัติ');
        }

        $request->update([
            'status' => ApprovalStatus::Rejected,
            'approved_by' => $approver->id,
            'review_note' => $note,
            'reviewed_at' => now(),
        ]);
    }
}
