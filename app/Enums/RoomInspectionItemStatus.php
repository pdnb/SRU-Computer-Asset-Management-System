<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum RoomInspectionItemStatus: string
{
    use HasLabels;

    case Pending = 'pending';
    case Checked = 'checked';

    public static function labels(): array
    {
        return [
            self::Pending->value => 'รอตรวจ',
            self::Checked->value => 'ตรวจแล้ว',
        ];
    }
}
