<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ค่าการใช้งานทรัพยากร (CPU/RAM/Disk) ที่ agent ส่งมาในแต่ละ heartbeat */
#[Fillable([
    'agent_device_id',
    'cpu_percent',
    'ram_percent',
    'disk_free_percent',
    'uptime_seconds',
    'session_state',
    'recorded_at',
])]
class AgentMetric extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'cpu_percent' => 'float',
            'ram_percent' => 'float',
            'disk_free_percent' => 'float',
            'uptime_seconds' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AgentDevice::class, 'agent_device_id');
    }

    public function prunable(): Builder
    {
        return static::where('recorded_at', '<', now()->subDays((int) config('agent.metrics_retention_days')));
    }
}
