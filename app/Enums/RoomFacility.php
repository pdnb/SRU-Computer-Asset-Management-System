<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum RoomFacility: string
{
    use HasLabels;

    case Lighting = 'lighting';
    case AirConditioner = 'air_conditioner';
    case Projector = 'projector';
    case Sound = 'sound';
    case RoomInterior = 'room_interior';
    case Whiteboard = 'whiteboard';
    case Equipment = 'equipment';

    public static function labels(): array
    {
        return [
            self::Lighting->value => 'ไฟฟ้าแสงสว่าง',
            self::AirConditioner->value => 'เครื่องปรับอากาศ',
            self::Projector->value => 'เครื่องโปรเจคเตอร์',
            self::Sound->value => 'เครื่องเสียง',
            self::RoomInterior->value => 'ความสะอาดภายในห้อง',
            self::Whiteboard->value => 'ความสะอาดกระดานไวท์บอร์ด',
            self::Equipment->value => 'ความสะอาดครุภัณฑ์',
        ];
    }

    public function isEquipment(): bool
    {
        return in_array($this, [
            self::Lighting,
            self::AirConditioner,
            self::Projector,
            self::Sound,
        ], true);
    }

    public function isCleanliness(): bool
    {
        return ! $this->isEquipment();
    }

    /**
     * @return list<self>
     */
    public static function equipmentCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $f) => $f->isEquipment()));
    }

    /**
     * @return list<self>
     */
    public static function cleanlinessCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $f) => $f->isCleanliness()));
    }
}
