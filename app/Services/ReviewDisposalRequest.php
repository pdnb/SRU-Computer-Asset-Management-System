<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\AssetStatus;
use App\Models\DisposalRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReviewDisposalRequest
{
    public static function approve(DisposalRequest $request, User $approver, ?string $note = null): void
    {
        if (! $request->status->isPending()) {
            throw new RuntimeException('คำขอนี้ไม่อยู่ในสถานะรออนุมัติ');
        }

        DB::transaction(function () use ($request, $approver, $note): void {
            $request->loadMissing('asset');

            $request->asset->update([
                'status' => AssetStatus::Disposed,
                'disposed_at' => now(),
            ]);

            $request->update([
                'status' => ApprovalStatus::Approved,
                'approved_by' => $approver->id,
                'review_note' => $note,
                'reviewed_at' => now(),
                'disposed_at' => now(),
            ]);
        });
    }

    public static function reject(DisposalRequest $request, User $approver, ?string $note = null): void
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
