<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum RepairTicketStatus: string
{
    use HasLabels;

    case Reported = 'reported';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public static function labels(): array
    {
        return [
            self::Reported->value => 'แจ้งเสียแล้ว',
            self::InProgress->value => 'กำลังซ่อม',
            self::Completed->value => 'ปิดงานแล้ว',
            self::Cancelled->value => 'ยกเลิก',
        ];
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Reported, self::InProgress], true);
    }
}
