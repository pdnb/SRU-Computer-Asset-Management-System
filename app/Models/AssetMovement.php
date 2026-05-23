<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'asset_id',
    'from_desk_id',
    'to_desk_id',
    'reason',
    'moved_by',
    'movement_request_id',
    'moved_at',
])]
class AssetMovement extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'moved_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function fromDesk(): BelongsTo
    {
        return $this->belongsTo(Desk::class, 'from_desk_id');
    }

    public function toDesk(): BelongsTo
    {
        return $this->belongsTo(Desk::class, 'to_desk_id');
    }

    public function mover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }

    public function movementRequest(): BelongsTo
    {
        return $this->belongsTo(MovementRequest::class);
    }

    /** "ย้าย [รหัส] จาก [A] ไปยัง [B] โดย [ชื่อ]" ตาม spec ข้อ 4 */
    public function summary(): string
    {
        $this->loadMissing(['asset', 'fromDesk.room.building', 'toDesk.room.building', 'mover']);

        $from = $this->fromDesk ? $this->fromDesk->locationLabel() : 'คลัง';
        $to   = $this->toDesk   ? $this->toDesk->locationLabel()   : 'คลัง';

        return "ย้าย {$this->asset->asset_code} จาก {$from} ไปยัง {$to} โดย {$this->mover->name}";
    }
}
