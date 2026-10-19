<?php

namespace App\Services;

use App\Enums\AssetType;
use App\Models\AgentDevice;
use App\Models\Asset;
use RuntimeException;

/**
 * ลงทะเบียนเครื่องที่ติดตั้ง agent
 *
 * - เครื่องเดิม (bios_serial ตรงกัน) จะได้ token ใหม่แทนที่ token เก่า เช่น หลังลง Windows ใหม่
 * - ผูกกับครุภัณฑ์ประเภทเคสตาม asset_code ถ้าครุภัณฑ์นั้นยังไม่ถูกเครื่องอื่นผูกไว้
 * - เครื่องที่ถูกเพิกถอนจะลงทะเบียนซ้ำไม่ได้ จนกว่าผู้ดูแลจะลบรายการเครื่องออก
 */
class EnrollAgentDevice
{
    /**
     * @param  array{asset_code: string, hostname: string, bios_serial?: string|null, agent_version?: string|null}  $data
     * @return array{device: AgentDevice, token: string}
     */
    public static function enroll(array $data): array
    {
        $biosSerial = self::normalizeSerial($data['bios_serial'] ?? null);

        $device = $biosSerial
            ? AgentDevice::query()->where('bios_serial', $biosSerial)->first()
            : null;

        if ($device?->isRevoked()) {
            throw new RuntimeException('เครื่องนี้ถูกเพิกถอนสิทธิ์ส่งข้อมูลแล้ว');
        }

        $device ??= new AgentDevice;

        [$plainToken, $tokenHash] = AgentDevice::generateToken();

        $codeChanged = $device->exists && trim((string) $device->asset_code_reported) !== trim($data['asset_code']);

        $device->fill([
            'asset_code_reported' => trim($data['asset_code']),
            'token_hash' => $tokenHash,
            'hostname' => $data['hostname'],
            'bios_serial' => $biosSerial,
            'agent_version' => $data['agent_version'] ?? $device->agent_version,
            'last_seen_at' => now(),
        ]);

        // รหัสเปลี่ยน → ผูกตามรหัสใหม่ (ไม่พบก็ปลดการผูกเดิม)
        // รหัสเดิม → คงการผูกที่มีอยู่ (เช่น ผู้ดูแลผูกเองในหน้าเว็บ) ถ้าหาครุภัณฑ์ตามรหัสไม่เจอ
        $asset = self::resolveAsset($data['asset_code'], $device);
        if ($asset || $codeChanged) {
            $device->asset_id = $asset?->id;
        }

        $device->save();

        return ['device' => $device, 'token' => $plainToken];
    }

    /** หาเคสตามรหัส; ถ้าเครื่องอื่นผูกครุภัณฑ์นี้อยู่แล้ว ไม่แย่งผูก ให้ผู้ดูแลตัดสินเอง */
    private static function resolveAsset(string $assetCode, AgentDevice $device): ?Asset
    {
        $asset = Asset::query()
            ->where('asset_code', trim($assetCode))
            ->where('type', AssetType::CaseUnit)
            ->first();

        if (! $asset) {
            return null;
        }

        $linkedElsewhere = AgentDevice::query()
            ->where('asset_id', $asset->id)
            ->when($device->exists, fn ($q) => $q->whereKeyNot($device->id))
            ->exists();

        return $linkedElsewhere ? null : $asset;
    }

    /** BIOS บางรุ่นคืนค่าหลอก เช่น "To be filled by O.E.M." ซึ่งใช้ระบุเครื่องไม่ได้ */
    public static function normalizeSerial(?string $serial): ?string
    {
        $serial = trim((string) $serial);

        if ($serial === '' || preg_match('/^(to be filled|default string|system serial|none|0+$)/i', $serial)) {
            return null;
        }

        return $serial;
    }
}
