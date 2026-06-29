<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum RoomInspectionStatus: string
{
    use HasLabels;

    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public static function labels(): array
    {
        return [
            self::InProgress->value => 'กำลังตรวจ',
            self::Completed->value => 'ปิดรอบครบ',
            self::Cancelled->value => 'ยกเลิก',
        ];
    }

    public function isActive(): bool
    {
        return $this === self::InProgress;
    }
}
