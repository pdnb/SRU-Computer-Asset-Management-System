<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['building_id', 'code', 'name', 'student_desk_count', 'description', 'is_active', 'ordering'])]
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

    public function desks(): HasMany
    {
        return $this->hasMany(Desk::class)->orderBy('desk_number');
    }

    public function activeDesks(): HasMany
    {
        return $this->desks()->where('is_active', true);
    }

    /** จำนวนโต๊ะทั้งหมดในห้อง รวมโต๊ะ 0 (ผู้สอน) */
    public function totalDeskCount(): int
    {
        return 1 + $this->student_desk_count;
    }
}
