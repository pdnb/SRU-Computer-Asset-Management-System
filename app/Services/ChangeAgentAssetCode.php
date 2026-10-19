<?php

namespace App\Services;

use App\Enums\AssetType;
use App\Models\AgentDevice;
use App\Models\Asset;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** เจ้าหน้าที่เปลี่ยนรหัสครุภัณฑ์จากไอคอน tray — ต้องเป็นเคสที่มีในระบบและยังไม่ผูกกับเครื่องอื่น */
class ChangeAgentAssetCode
{
    public static function change(AgentDevice $device, string $assetCode): Asset
    {
        $assetCode = trim($assetCode);

        $asset = Asset::query()
            ->where('asset_code', $assetCode)
            ->where('type', AssetType::CaseUnit)
            ->first();

        if (! $asset) {
            throw new HttpException(422, 'ไม่พบรหัสครุภัณฑ์นี้ในระบบ (ต้องเป็นครุภัณฑ์ประเภทเคส)');
        }

        $other = AgentDevice::query()
            ->where('asset_id', $asset->id)
            ->whereKeyNot($device->id)
            ->whereNull('revoked_at')
            ->first();

        if ($other) {
            throw new HttpException(409, "ครุภัณฑ์นี้ผูกกับเครื่อง {$other->hostname} อยู่แล้ว");
        }

        // เครื่องที่ถูกเพิกถอนแต่ยังถือครุภัณฑ์นี้ไว้ ต้องปล่อยก่อนเพราะ asset_id เป็น unique
        AgentDevice::query()->where('asset_id', $asset->id)->whereKeyNot($device->id)->update(['asset_id' => null]);

        $device->update([
            'asset_code_reported' => $assetCode,
            'asset_id' => $asset->id,
        ]);

        return $asset;
    }
}
