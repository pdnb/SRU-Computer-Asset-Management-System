<?php

namespace App\Models;

use App\Enums\AssetStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'repair_ticket_id',
    'asset_id',
    'equipment_id',
    'symptom',
    'actions_taken',
    'parts_used',
    'cost',
    'status_after',
    'repaired_by',
    'repaired_at',
])]
class RepairHistory extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status_after' => AssetStatus::class,
            'cost' => 'decimal:2',
            'repaired_at' => 'datetime',
        ];
    }

    public function repairTicket(): BelongsTo
    {
        return $this->belongsTo(RepairTicket::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'repaired_by');
    }
}
