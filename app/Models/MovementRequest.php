<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'asset_id',
    'from_desk_id',
    'to_desk_id',
    'reason',
    'status',
    'requested_by',
    'approved_by',
    'review_note',
    'reviewed_at',
])]
class MovementRequest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ApprovalStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function fromDesk(): BelongsTo
    {
        return $this->belongsTo(Desk::class, 'from_desk_id');
    }

    public function toDesk(): BelongsTo
    {
        return $this->belongsTo(Desk::class, 'to_desk_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function assetMovement(): HasOne
    {
        return $this->hasOne(AssetMovement::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ApprovalStatus::Pending);
    }
}
