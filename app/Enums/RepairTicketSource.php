<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum RepairTicketSource: string
{
    use HasLabels;

    case PublicDeskQr = 'public_desk_qr';
    case Staff = 'staff';
    case Admin = 'admin';
    case RoomInspection = 'room_inspection';

    public static function labels(): array
    {
        return [
            self::PublicDeskQr->value => 'สแกน QR โต๊ะ (สาธารณะ)',
            self::Staff->value => 'เจ้าหน้าที่',
            self::Admin->value => 'ผู้ดูแลระบบ',
            self::RoomInspection->value => 'ตรวจเช็คห้อง',
        ];
    }
}
