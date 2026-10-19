<?php

namespace App\Models;

use App\Enums\AgentCommandStatus;
use App\Enums\AgentCommandType;
use Database\Factories\AgentCommandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** คำสั่งที่ผู้ดูแลส่งไปยังเครื่อง (agent ดึงไปทำผ่าน polling) — เก็บไว้เป็นประวัติการสั่งงานด้วย */
#[Fillable([
    'agent_device_id',
    'target_device_id',
    'type',
    'payload',
    'status',
    'issued_by',
    'delivered_at',
    'completed_at',
    'result',
    'expires_at',
])]
class AgentCommand extends Model
{
    /** @use HasFactory<AgentCommandFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => AgentCommandType::class,
            'status' => AgentCommandStatus::class,
            'payload' => 'array',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AgentDevice::class, 'agent_device_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(AgentDevice::class, 'target_device_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isPending(): bool
    {
        return $this->status === AgentCommandStatus::Pending;
    }

    /** คำสั่งที่รอส่งและยังไม่หมดเวลา */
    public function scopeDeliverable(Builder $query): Builder
    {
        return $query->where('status', AgentCommandStatus::Pending)->where('expires_at', '>', now());
    }
}
