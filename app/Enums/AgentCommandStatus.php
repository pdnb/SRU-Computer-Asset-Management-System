<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum AgentCommandStatus: string
{
    use HasLabels;

    case Pending = 'pending';
    case Sent = 'sent';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public static function labels(): array
    {
        return [
            self::Pending->value => 'รอส่ง',
            self::Sent->value => 'ส่งถึงเครื่องแล้ว',
            self::Succeeded->value => 'สำเร็จ',
            self::Failed->value => 'ล้มเหลว',
            self::Expired->value => 'หมดเวลา',
            self::Cancelled->value => 'ยกเลิก',
        ];
    }

    /** สี badge ของ Filament */
    public function color(): string
    {
        return match ($this) {
            self::Pending, self::Sent => 'warning',
            self::Succeeded => 'success',
            self::Failed => 'danger',
            self::Expired, self::Cancelled => 'gray',
        };
    }
}
