<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum UserRole: string
{
    use HasLabels;

    case Admin = 'admin';
    case Staff = 'staff';
    case User = 'user';

    public static function labels(): array
    {
        return [
            self::Admin->value => 'ผู้ดูแลระบบ',
            self::Staff->value => 'เจ้าหน้าที่เทคนิค',
            self::User->value => 'ผู้ใช้งานทั่วไป',
        ];
    }

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function isStaff(): bool
    {
        return $this === self::Staff;
    }

    public function canManageStructure(): bool
    {
        return $this === self::Admin;
    }

    public function canRepairAssets(): bool
    {
        return $this === self::Admin || $this === self::Staff;
    }
}
