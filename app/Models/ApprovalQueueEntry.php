<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Read-only view model สำหรับรวมคำขออนุมัติย้ายและจำหน่ายที่รอดำเนินการ
 */
class ApprovalQueueEntry extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'approval_queue_entries';

    protected $guarded = [];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function typeLabel(): string
    {
        return match ($this->approval_type) {
            'movement' => 'ย้ายตำแหน่ง',
            'disposal' => 'จำหน่าย',
            default => $this->approval_type,
        };
    }

    public static function pendingQuery(): Builder
    {
        $movement = MovementRequest::query()
            ->pending()
            ->select([
                'id',
                DB::raw("'movement' as approval_type"),
                'asset_id',
                'reason',
                'requested_by',
                'created_at',
            ]);

        $disposal = DisposalRequest::query()
            ->pending()
            ->select([
                'id',
                DB::raw("'disposal' as approval_type"),
                'asset_id',
                'reason',
                'requested_by',
                'created_at',
            ]);

        return static::query()
            ->fromSub($movement->unionAll($disposal), 'approval_queue_entries')
            ->orderByDesc('created_at');
    }
}
