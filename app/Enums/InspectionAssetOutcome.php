<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum InspectionAssetOutcome: string
{
    use HasLabels;

    case Ok = 'ok';
    case Damaged = 'damaged';
    case Missing = 'missing';

    public static function labels(): array
    {
        return [
            self::Ok->value => 'ปกติ',
            self::Damaged->value => 'ชำรุด',
            self::Missing->value => 'หาย',
        ];
    }

    public function requiresNote(): bool
    {
        return $this === self::Missing;
    }

    public function createsRepairTicket(): bool
    {
        return $this === self::Damaged;
    }

    public function isFollowup(): bool
    {
        return $this === self::Missing;
    }
}
