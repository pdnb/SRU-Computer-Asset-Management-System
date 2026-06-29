<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum FacilityEquipmentOutcome: string
{
    use HasLabels;

    case Ok = 'ok';
    case Damaged = 'damaged';
    case NotPresent = 'not_present';

    public static function labels(): array
    {
        return [
            self::Ok->value => 'ปกติ',
            self::Damaged->value => 'ชำรุด',
            self::NotPresent->value => 'ไม่มี',
        ];
    }

    public function requiresNote(): bool
    {
        return $this === self::Damaged;
    }

    public function opensFollowup(): bool
    {
        return $this === self::Damaged;
    }
}
