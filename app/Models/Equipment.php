<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\EquipmentCategory;
use App\Support\EquipmentPlaceOptions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'mis_asset_id',
    'asset_code',
    'category',
    'name',
    'brand',
    'model',
    'serial_number',
    'room_id',
    'location_id',
    'location_note',
    'ip_address',
    'mac_address',
    'status',
    'mis_status',
    'qr_token',
    'notes',
    'registered_at',
    'disposed_at',
])]
class Equipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'equipment';

    protected static function booted(): void
    {
        static::creating(function (Equipment $equipment) {
            if (empty($equipment->qr_token)) {
                $equipment->qr_token = (string) Str::uuid();
            }
        });

        static::forceDeleting(function (Equipment $equipment) {
            $equipment->images()->get()->each(fn (EquipmentImage $image) => $image->delete());
        });
    }

    protected function casts(): array
    {
        return [
            'category' => EquipmentCategory::class,
            'status' => AssetStatus::class,
            'registered_at' => 'datetime',
            'disposed_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function repairTickets(): HasMany
    {
        return $this->hasMany(RepairTicket::class);
    }

    public function openRepairTickets(): HasMany
    {
        return $this->repairTickets()->open();
    }

    public function repairHistories(): HasMany
    {
        return $this->hasMany(RepairHistory::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(EquipmentMovement::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(EquipmentImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * "อาคาร / ห้อง" หรือ "อาคาร / สถานที่" ของครุภัณฑ์ หรือ "คลัง" เมื่อไม่ได้ผูกห้องหรือสถานที่
     */
    public function placeLabel(): string
    {
        if ($this->room) {
            $this->room->loadMissing('building');

            return "{$this->room->building->code} / {$this->room->code}";
        }

        if ($this->location) {
            $this->location->loadMissing('building');

            return $this->location->building
                ? "{$this->location->building->code} / {$this->location->code}"
                : $this->location->code;
        }

        return 'คลัง';
    }

    /**
     * คีย์ตำแหน่งปัจจุบัน: room:{id} / location:{id} / storage
     */
    public function placeKey(): string
    {
        return EquipmentPlaceOptions::keyFor($this->room_id, $this->location_id);
    }
}
