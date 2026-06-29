<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum InspectionAssetSlot: string
{
    use HasLabels;

    case Case = 'case';
    case Monitor = 'monitor';

    public static function labels(): array
    {
        return [
            self::Case->value => 'เคส',
            self::Monitor->value => 'จอ',
        ];
    }

    public function deskForeignKey(): string
    {
        return match ($this) {
            self::Case => 'case_asset_id',
            self::Monitor => 'monitor_asset_id',
        };
    }
}
