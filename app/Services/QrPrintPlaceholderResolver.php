<?php

namespace App\Services;

use App\Enums\QrPrintTemplateType;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class QrPrintPlaceholderResolver
{
    /**
     * @return array<string, string>
     */
    public function resolve(QrPrintTemplateType $type, Model $model): array
    {
        return match ($type) {
            QrPrintTemplateType::Asset => $model instanceof Equipment
                ? $this->resolveEquipment($model)
                : $this->resolveAsset($this->asAsset($model)),
            QrPrintTemplateType::Desk => $this->resolveDesk($this->asDesk($model)),
        };
    }

    /**
     * @return array<string, string>
     */
    private function resolveAsset(Asset $asset): array
    {
        return [
            'asset_code' => $asset->asset_code,
            'type' => $asset->type->label(),
            'brand' => $asset->brand ?? '',
            'model' => $asset->model ?? '',
            'url' => QrCodeGenerator::assetUrl($asset->qr_token),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function resolveEquipment(Equipment $equipment): array
    {
        return [
            'asset_code' => $equipment->asset_code,
            'type' => $equipment->category->label(),
            'brand' => $equipment->brand ?? '',
            'model' => $equipment->model ?? '',
            'place' => $equipment->placeLabel(),
            'url' => QrCodeGenerator::equipmentUrl($equipment->qr_token),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function resolveDesk(Desk $desk): array
    {
        $desk->loadMissing('room.building');

        return [
            'desk_label' => $desk->displayLabel(),
            'desk_asset_code' => $desk->asset_code ?? '',
            'room_code' => $desk->room->code,
            'room_name' => $desk->room->name,
            'building_code' => $desk->room->building->code,
            'room_line' => sprintf(
                '%s / %s — %s',
                $desk->room->building->code,
                $desk->room->code,
                $desk->room->name,
            ),
            'url' => QrCodeGenerator::deskUrl($desk->qr_token),
        ];
    }

    private function asAsset(Model $model): Asset
    {
        if (! $model instanceof Asset) {
            throw new InvalidArgumentException('Expected an Asset model for asset QR template.');
        }

        return $model;
    }

    private function asDesk(Model $model): Desk
    {
        if (! $model instanceof Desk) {
            throw new InvalidArgumentException('Expected a Desk model for desk QR template.');
        }

        return $model;
    }
}
