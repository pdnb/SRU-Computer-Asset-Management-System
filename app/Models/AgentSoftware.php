<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ซอฟต์แวร์ที่ติดตั้งบนเครื่อง (แทนที่ทั้งชุดทุกครั้งที่ agent ส่ง inventory) */
#[Fillable([
    'agent_device_id',
    'name',
    'version',
    'publisher',
    'install_date',
])]
class AgentSoftware extends Model
{
    protected $table = 'agent_software';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'install_date' => 'date',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AgentDevice::class, 'agent_device_id');
    }
}
