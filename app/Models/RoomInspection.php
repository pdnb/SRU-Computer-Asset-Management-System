<?php

namespace App\Models;

use App\Enums\RoomInspectionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'room_id',
    'inspector_id',
    'status',
    'started_at',
    'completed_at',
    'cancelled_by',
    'cancel_reason',
    'notes',
])]
class RoomInspection extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => RoomInspectionStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RoomInspectionItem::class);
    }

    public function facilityChecks(): HasMany
    {
        return $this->hasMany(RoomInspectionFacilityCheck::class);
    }

    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', RoomInspectionStatus::InProgress);
    }

    public function scopeForRoom(Builder $query, int|Room $room): Builder
    {
        $roomId = $room instanceof Room ? $room->id : $room;

        return $query->where('room_id', $roomId);
    }

    public function isEditable(): bool
    {
        return $this->status->isActive();
    }

    public function checkedCount(): int
    {
        return $this->items()->where('status', 'checked')->count();
    }

    public function totalCount(): int
    {
        return $this->items()->count();
    }

    public function progressLabel(): string
    {
        return "{$this->checkedCount()}/{$this->totalCount()}";
    }

    public function isFullyChecked(): bool
    {
        return $this->checkedCount() === $this->totalCount() && $this->totalCount() > 0;
    }

    public function facilityCheckedCount(): int
    {
        return $this->facilityChecks()->whereNotNull('outcome')->count();
    }

    public function facilityTotalCount(): int
    {
        return $this->facilityChecks()->count();
    }

    public function facilityProgressLabel(): string
    {
        return "{$this->facilityCheckedCount()}/{$this->facilityTotalCount()}";
    }

    public function areFacilitiesFullyChecked(): bool
    {
        $total = $this->facilityTotalCount();

        return $total > 0 && $this->facilityCheckedCount() === $total;
    }

    public function isReadyToComplete(): bool
    {
        return $this->isFullyChecked() && $this->areFacilitiesFullyChecked();
    }
}
