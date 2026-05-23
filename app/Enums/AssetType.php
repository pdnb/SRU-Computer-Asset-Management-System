<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum AssetType: string
{
    use HasLabels;

    case CaseUnit = 'case';
    case Monitor = 'monitor';

    public static function labels(): array
    {
        return [
            self::CaseUnit->value => 'เคส',
            self::Monitor->value => 'หน้าจอ',
        ];
    }

    public function deskForeignKey(): string
    {
        return match ($this) {
            self::CaseUnit => 'case_asset_id',
            self::Monitor => 'monitor_asset_id',
        };
    }
}
