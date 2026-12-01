<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'equipment_id',
    'from_room_id',
    'to_room_id',
    'from_location_id',
    'to_location_id',
    'reason',
    'moved_by',
    'moved_at',
])]
class EquipmentMovement extends Model
{
    protected function casts(): array
    {
        return [
            'moved_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function fromRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'from_room_id');
    }

    public function toRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'to_room_id');
    }

    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function mover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }

    /** รหัสห้อง/สถานที่ต้นทาง หรือ "คลัง" */
    public function fromPlaceLabel(): string
    {
        return $this->fromRoom?->code ?? $this->fromLocation?->code ?? 'คลัง';
    }

    /** รหัสห้อง/สถานที่ปลายทาง หรือ "คลัง" */
    public function toPlaceLabel(): string
    {
        return $this->toRoom?->code ?? $this->toLocation?->code ?? 'คลัง';
    }
}
