<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'room_id',
    'desk_number',
    'label',
    'asset_code',
    'case_asset_id',
    'monitor_asset_id',
    'qr_token',
    'is_active',
])]
class Desk extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Desk $desk) {
            if (empty($desk->qr_token)) {
                $desk->qr_token = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'desk_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function caseAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'case_asset_id');
    }

    public function monitorAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'monitor_asset_id');
    }

    public function repairTickets(): HasMany
    {
        return $this->hasMany(RepairTicket::class);
    }

    public function movementsFrom(): HasMany
    {
        return $this->hasMany(AssetMovement::class, 'from_desk_id');
    }

    public function movementsTo(): HasMany
    {
        return $this->hasMany(AssetMovement::class, 'to_desk_id');
    }

    public function scopeInstructor(Builder $query): Builder
    {
        return $query->where('desk_number', 0);
    }

    public function scopeStudent(Builder $query): Builder
    {
        return $query->where('desk_number', '>', 0);
    }

    public function isInstructorDesk(): bool
    {
        return $this->desk_number === 0;
    }

    public function displayLabel(): string
    {
        if ($this->label) {
            return $this->label;
        }

        return $this->isInstructorDesk()
            ? 'โต๊ะผู้สอน (0)'
            : "โต๊ะ {$this->desk_number}";
    }

    /**
     * สีรวมโต๊ะสำหรับแดชบอร์ด: ไม่ครบ 2 ชิ้น > แดง > เหลือง > เขียว > เทา
     */
    public function aggregateTrafficLightColor(): string
    {
        $assets = collect([$this->caseAsset, $this->monitorAsset])->filter();

        if ($assets->count() < 2) {
            return 'red';
        }

        $colors = $assets->map(fn (Asset $asset) => $asset->status->trafficLightColor());

        if ($colors->contains('red')) {
            return 'red';
        }

        if ($colors->contains('yellow')) {
            return 'yellow';
        }

        if ($colors->isEmpty() || $colors->every(fn (string $c) => $c === 'gray')) {
            return 'gray';
        }

        return 'green';
    }

    public function hasIssue(): bool
    {
        return in_array($this->aggregateTrafficLightColor(), ['red', 'yellow'], true);
    }

    /** "อาคาร / ห้อง — โต๊ะ X" สำหรับแสดงใน log ประวัติย้าย */
    public function locationLabel(): string
    {
        $this->loadMissing('room.building');

        return "{$this->room->building->code} / {$this->room->code} — {$this->displayLabel()}";
    }
}
