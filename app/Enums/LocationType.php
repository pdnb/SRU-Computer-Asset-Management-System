<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum LocationType: string
{
    use HasLabels;

    case ServerRoom = 'server_room';
    case Office = 'office';
    case MeetingRoom = 'meeting_room';
    case Corridor = 'corridor';
    case Storage = 'storage';
    case Other = 'other';

    public static function labels(): array
    {
        return [
            self::ServerRoom->value => 'ห้อง Server/ห้องเครือข่าย',
            self::Office->value => 'สำนักงาน',
            self::MeetingRoom->value => 'ห้องประชุม',
            self::Corridor->value => 'ทางเดิน/โถง',
            self::Storage->value => 'ห้องเก็บของ',
            self::Other->value => 'อื่นๆ',
        ];
    }

    public function color(): string
    {
        return match ($this) {
            self::ServerRoom => 'info',
            self::Office => 'primary',
            self::MeetingRoom => 'success',
            self::Corridor => 'gray',
            self::Storage => 'warning',
            self::Other => 'gray',
        };
    }
}
