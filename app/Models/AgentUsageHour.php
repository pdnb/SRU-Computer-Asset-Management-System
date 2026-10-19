<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** สรุปการใช้งานเครื่องรายชั่วโมง (เก็บถาวร) — นับเพิ่มทุกครั้งที่ agent ส่ง heartbeat */
#[Table('agent_usage_hourly')]
#[Fillable([
    'agent_device_id',
    'room_id',
    'hour',
    'powered_minutes',
    'in_use_minutes',
    'cpu_avg',
    'samples',
])]
class AgentUsageHour extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'hour' => 'datetime',
            'powered_minutes' => 'integer',
            'in_use_minutes' => 'integer',
            'cpu_avg' => 'float',
            'samples' => 'integer',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AgentDevice::class, 'agent_device_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
