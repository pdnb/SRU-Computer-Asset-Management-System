<?php

namespace App\Models;

use App\Enums\InspectionAssetOutcome;
use App\Enums\RoomInspectionItemStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'room_inspection_id',
    'desk_id',
    'status',
    'checked_at',
    'checked_by',
    'notes',
])]
class RoomInspectionItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => RoomInspectionItemStatus::class,
            'checked_at' => 'datetime',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(RoomInspection::class, 'room_inspection_id');
    }

    public function desk(): BelongsTo
    {
        return $this->belongsTo(Desk::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(RoomInspectionItemAsset::class);
    }

    public function isComplete(): bool
    {
        return $this->assets()
            ->where(function ($query) {
                $query->whereNotNull('asset_id')
                    ->whereNull('outcome');
            })
            ->doesntExist();
    }

    public function hasDiscrepancy(): bool
    {
        return $this->assets()
            ->whereIn('outcome', [
                InspectionAssetOutcome::Damaged->value,
                InspectionAssetOutcome::Missing->value,
            ])
            ->exists();
    }
}
