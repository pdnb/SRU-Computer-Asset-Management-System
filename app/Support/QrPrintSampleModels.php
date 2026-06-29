<?php

namespace App\Support;

use App\Enums\QrPrintTemplateType;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Desk;
use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QrPrintSampleModels
{
    public static function forType(QrPrintTemplateType $type): Model
    {
        return match ($type) {
            QrPrintTemplateType::Asset => self::asset(),
            QrPrintTemplateType::Desk => self::desk(),
        };
    }

    private static function asset(): Asset
    {
        return Asset::factory()->caseUnit()->make([
            'asset_code' => 'SAMPLE-001',
            'brand' => 'Dell',
            'model' => 'OptiPlex 3060',
            'qr_token' => (string) Str::uuid(),
        ]);
    }

    private static function desk(): Desk
    {
        $building = Building::factory()->make([
            'code' => 'DIP',
            'name' => 'อาคารตัวอย่าง',
        ]);

        $room = Room::factory()->make([
            'code' => 'COM-1',
            'name' => 'ห้องปฏิบัติการ 1',
        ]);
        $room->setRelation('building', $building);

        $desk = Desk::factory()->make([
            'desk_number' => 5,
            'qr_token' => (string) Str::uuid(),
        ]);
        $desk->setRelation('room', $room);

        return $desk;
    }
}
