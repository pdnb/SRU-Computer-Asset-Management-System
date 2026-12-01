<?php

namespace App\Models;

use App\Enums\RepairTicketSource;
use App\Enums\RepairTicketStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'ticket_no',
    'asset_id',
    'equipment_id',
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

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /** ครุภัณฑ์ที่แจ้งซ่อม (คอมพิวเตอร์หรือครุภัณฑ์อื่นๆ) */
    public function subject(): Asset|Equipment|null
    {
        return $this->asset ?? $this->equipment;
    }

    /** รหัสครุภัณฑ์ของใบงาน */
    protected function subjectCode(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->subject()?->asset_code);
    }

    /** ประเภท/หมวดของครุภัณฑ์ในใบงาน */
    protected function subjectLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            $subject = $this->subject();

            return match (true) {
                $subject instanceof Asset => $subject->type?->label(),
                $subject instanceof Equipment => $subject->category?->label(),
                default => null,
            };
        });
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
