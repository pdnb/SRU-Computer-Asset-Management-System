<?php

namespace App\Models;

use App\Enums\RepairTicketSource;
use App\Enums\RepairTicketStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'ticket_no',
    'asset_id',
    'desk_id',
    'status',
    'source',
    'symptom',
    'reporter_name',
    'reporter_contact',
    'reported_by',
    'assigned_to',
    'reported_at',
    'started_at',
    'completed_at',
])]
class RepairTicket extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => RepairTicketStatus::class,
            'source' => RepairTicketSource::class,
            'reported_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function desk(): BelongsTo
    {
        return $this->belongsTo(Desk::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function repairHistory(): HasOne
    {
        return $this->hasOne(RepairHistory::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            RepairTicketStatus::Reported,
            RepairTicketStatus::InProgress,
        ]);
    }
}
