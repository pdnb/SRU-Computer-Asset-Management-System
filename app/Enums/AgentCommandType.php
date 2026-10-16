<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum AgentCommandType: string
{
    use HasLabels;

    case Shutdown = 'shutdown';
    case Restart = 'restart';
    case Lock = 'lock';
    case Logoff = 'logoff';
    case Message = 'message';
    case Wake = 'wake';

    public static function labels(): array
    {
        return [
            self::Shutdown->value => 'ปิดเครื่อง',
            self::Restart->value => 'รีสตาร์ท',
            self::Lock->value => 'ล็อกหน้าจอ',
            self::Logoff->value => 'ออกจากระบบ',
            self::Message->value => 'ส่งข้อความ',
            self::Wake->value => 'เปิดเครื่อง (Wake-on-LAN)',
        ];
    }

    /** คำสั่งที่มีการหน่วงเวลาให้ผู้ใช้บันทึกงานก่อน */
    public function hasDelay(): bool
    {
        return in_array($this, [self::Shutdown, self::Restart, self::Logoff], true);
    }

    /** คำสั่งที่ส่งถึงเครื่องเป้าหมายโดยตรง (ต้องออนไลน์) */
    public function requiresOnlineTarget(): bool
    {
        return $this !== self::Wake;
    }
}
