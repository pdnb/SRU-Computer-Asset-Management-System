<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum EquipmentCategory: string
{
    use HasLabels;

    case Network = 'network';
    case Printer = 'printer';
    case Display = 'display';
    case Other = 'other';

    public static function labels(): array
    {
        return [
            self::Network->value => 'อุปกรณ์เครือข่าย',
            self::Printer->value => 'เครื่องพิมพ์/สแกนเนอร์',
            self::Display->value => 'โปรเจคเตอร์/จอแสดงผล',
            self::Other->value => 'อื่นๆ',
        ];
    }

    public function color(): string
    {
        return match ($this) {
            self::Network => 'info',
            self::Printer => 'warning',
            self::Display => 'primary',
            self::Other => 'gray',
        };
    }
}
