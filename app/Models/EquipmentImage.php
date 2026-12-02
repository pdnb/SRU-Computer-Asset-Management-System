<?php

namespace App\Models;

use Database\Factories\EquipmentImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'equipment_id',
    'path',
    'sort_order',
])]
class EquipmentImage extends Model
{
    /** @use HasFactory<EquipmentImageFactory> */
    use HasFactory;

    public const DISK = 'public';

    public const DIRECTORY = 'equipment-images';

    protected static function booted(): void
    {
        static::deleted(function (EquipmentImage $image) {
            Storage::disk(self::DISK)->delete($image->path);
        });
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function url(): string
    {
        return Storage::disk(self::DISK)->url($this->path);
    }
}
