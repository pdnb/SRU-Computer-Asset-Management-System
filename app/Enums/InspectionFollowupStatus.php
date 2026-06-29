<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum InspectionFollowupStatus: string
{
    use HasLabels;

    case Open = 'open';
    case Resolved = 'resolved';

    public static function labels(): array
    {
        return [
            self::Open->value => 'รอติดตาม',
            self::Resolved->value => 'จัดการแล้ว',
        ];
    }
}
