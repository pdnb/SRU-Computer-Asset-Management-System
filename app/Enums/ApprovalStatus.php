<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum ApprovalStatus: string
{
    use HasLabels;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public static function labels(): array
    {
        return [
            self::Pending->value => 'รออนุมัติ',
            self::Approved->value => 'อนุมัติแล้ว',
            self::Rejected->value => 'ปฏิเสธ',
        ];
    }

    public function isPending(): bool
    {
        return $this === self::Pending;
    }
}
