<?php

namespace App\Models;

use App\Enums\InspectionAssetOutcome;
use App\Enums\InspectionAssetSlot;
use App\Enums\InspectionFollowupStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'room_inspection_item_id',
    'slot',
    'asset_id',
    'outcome',
    'note',
    'repair_ticket_id',
    'followup_status',
    'resolved_by',
    'resolved_at',
    'resolution_notes',
])]
class RoomInspectionItemAsset extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'slot' => InspectionAssetSlot::class,
            'outcome' => InspectionAssetOutcome::class,
            'followup_status' => InspectionFollowupStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(RoomInspectionItem::class, 'room_inspection_item_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function repairTicket(): BelongsTo
    {
        return $this->belongsTo(RepairTicket::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isApplicable(): bool
    {
        return $this->asset_id !== null;
    }

    public function scopeOpenFollowups(Builder $query): Builder
    {
        return $query
            ->where('outcome', InspectionAssetOutcome::Missing)
            ->where('followup_status', InspectionFollowupStatus::Open);
    }
}
