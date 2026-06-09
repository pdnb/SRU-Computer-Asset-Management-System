<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum AssetStatus: string
{
    use HasLabels;

    case InService = 'in_service';
    case Damaged = 'damaged';
    case Repairing = 'repairing';
    case Spare = 'spare';
    case AwaitingDisposal = 'awaiting_disposal';
    case Disposed = 'disposed';

    public static function labels(): array
    {
        return [
            self::InService->value => 'ใช้งานปกติ',
            self::Damaged->value => 'ชำรุด (รอซ่อม)',
            self::Repairing->value => 'กำลังซ่อม',
            self::Spare->value => 'สำรอง (ในคลัง)',
            self::AwaitingDisposal->value => 'รอแทงจำหน่าย',
            self::Disposed->value => 'จำหน่ายออก',
        ];
    }

    /** สีไฟจราจรสำหรับแดชบอร์ดโต๊ะ */
    public function trafficLightColor(): string
    {
        return match ($this) {
            self::InService => 'green',
            self::Damaged,
            self::Repairing => 'yellow',
            self::Spare => 'gray',
            self::AwaitingDisposal,
            self::Disposed => 'red',
        };
    }

    public function isOperational(): bool
    {
        return $this === self::InService;
    }
}
