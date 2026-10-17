<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** นาทีที่โปรแกรมเปิดอยู่ใน session ผู้ใช้ รายชั่วโมง (ไม่เก็บชื่อผู้ใช้) */
#[Table('agent_app_usage_hourly')]
#[Fillable([
    'agent_device_id',
    'room_id',
    'hour',
    'app_key',
    'app_name',
    'minutes',
])]
class AgentAppUsageHour extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'hour' => 'datetime',
            'minutes' => 'integer',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AgentDevice::class, 'agent_device_id');
    }
}
