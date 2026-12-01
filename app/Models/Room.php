<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['building_id', 'inspector_id', 'code', 'name', 'student_desk_count', 'description', 'is_active', 'ordering'])]
class Room extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Room $room): void {
            if ($room->ordering !== null && $room->ordering > 0) {
                return;
            }

            $room->ordering = (int) static::query()
                ->where('building_id', $room->building_id)
                ->max('ordering') + 1;
        });
    }

    protected function casts(): array
    {
        return [
            'student_desk_count' => 'integer',
            'is_active' => 'boolean',
            'ordering' => 'integer',
        ];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function hasInspector(): bool
    {
        return $this->inspector_id !== null;
    }

    public function desks(): HasMany
    {
        return $this->hasMany(Desk::class)->orderBy('desk_number');
    }

    public function activeDesks(): HasMany
    {
        return $this->desks()->where('is_active', true);
    }

    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(RoomInspection::class);
    }

    public function activeInspection(): ?RoomInspection
    {
        return $this->inspections()
            ->inProgress()
            ->latest('started_at')
            ->first();
    }

    /** จำนวนโต๊ะทั้งหมดในห้อง รวมโต๊ะ 0 (ผู้สอน) */
    public function totalDeskCount(): int
    {
        return 1 + $this->student_desk_count;
    }
}
