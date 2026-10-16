<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\AssetType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'mis_asset_id',
    'asset_code',
    'type',
    'brand',
    'model',
    'serial_number',
    'status',
    'mis_status',
    'qr_token',
    'notes',
    'registered_at',
    'disposed_at',
])]
class Asset extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Asset $asset) {
            if (empty($asset->qr_token)) {
                $asset->qr_token = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => AssetType::class,
            'status' => AssetStatus::class,
            'registered_at' => 'datetime',
            'disposed_at' => 'datetime',
        ];
    }

    public function deskAsCase(): HasOne
    {
        return $this->hasOne(Desk::class, 'case_asset_id');
    }

    public function deskAsMonitor(): HasOne
    {
        return $this->hasOne(Desk::class, 'monitor_asset_id');
    }

    /** โต๊ะที่ครุภัณฑ์ชิ้นนี้ติดอยู่ (เคสหรือจอ) */
    public function currentDesk(): ?Desk
    {
        return $this->deskAsCase()->first() ?? $this->deskAsMonitor()->first();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(AssetMovement::class);
    }

    public function movementRequests(): HasMany
    {
        return $this->hasMany(MovementRequest::class);
    }

    public function disposalRequests(): HasMany
    {
        return $this->hasMany(DisposalRequest::class);
    }

    public function repairTickets(): HasMany
    {
        return $this->hasMany(RepairTicket::class);
    }

    public function repairHistories(): HasMany
    {
        return $this->hasMany(RepairHistory::class);
    }

    public function openRepairTickets(): HasMany
    {
        return $this->repairTickets()->open();
    }

    /** เครื่องที่ติดตั้ง agent และผูกกับครุภัณฑ์ชิ้นนี้ */
    public function agentDevice(): HasOne
    {
        return $this->hasOne(AgentDevice::class);
    }

    public function isOnDesk(): bool
    {
        return $this->currentDesk() !== null;
    }

    /** ครุภัณฑ์ที่ยังไม่ผูกกับโต๊ะใด (หรือยกเว้นชิ้นที่เลือกอยู่) */
    public function scopeAvailableForAssignment(Builder $query, ?int $exceptId = null): Builder
    {
        return $query->where(function (Builder $q) use ($exceptId) {
            $q->whereDoesntHave('deskAsCase')
                ->whereDoesntHave('deskAsMonitor');

            if ($exceptId) {
                $q->orWhere('id', $exceptId);
            }
        });
    }
}
