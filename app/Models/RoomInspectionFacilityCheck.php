<?php

namespace App\Models;

use App\Enums\FacilityCleanlinessOutcome;
use App\Enums\FacilityEquipmentOutcome;
use App\Enums\InspectionFollowupStatus;
use App\Enums\RoomFacility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'room_inspection_id',
    'facility',
    'outcome',
    'note',
    'checked_at',
    'checked_by',
    'followup_status',
    'resolved_by',
    'resolved_at',
    'resolution_notes',
])]
class RoomInspectionFacilityCheck extends Model
{
    protected function casts(): array
    {
        return [
            'facility' => RoomFacility::class,
            'followup_status' => InspectionFollowupStatus::class,
            'checked_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(RoomInspection::class, 'room_inspection_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isChecked(): bool
    {
        return $this->outcome !== null;
    }

    public function outcomeLabel(): string
    {
        if ($this->outcome === null) {
            return '—';
        }

        if ($this->facility->isEquipment()) {
            return FacilityEquipmentOutcome::from($this->outcome)->label();
        }

        return FacilityCleanlinessOutcome::from($this->outcome)->label();
    }

    public function scopeOpenFollowups(Builder $query): Builder
    {
        return $query->where('followup_status', InspectionFollowupStatus::Open);
    }
}
