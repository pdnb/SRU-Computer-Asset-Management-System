<?php

namespace App\Services;

use App\Models\AgentDevice;

/** บันทึกสเปกฮาร์ดแวร์ล่าสุดของเครื่อง (ไม่แก้ข้อมูลครุภัณฑ์ — ถ้า serial ไม่ตรงจะแสดงเตือนใน UI แทน) */
class SyncAgentSpecs
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function sync(AgentDevice $device, array $data): void
    {
        $device->fill([
            'hostname' => $data['hostname'],
            'bios_serial' => EnrollAgentDevice::normalizeSerial($data['bios_serial'] ?? null) ?? $device->bios_serial,
            'manufacturer' => $data['manufacturer'] ?? null,
            'model' => $data['model'] ?? null,
            'cpu' => $data['cpu'] ?? null,
            'ram_mb' => $data['ram_mb'] ?? null,
            'os_name' => $data['os_name'] ?? null,
            'os_version' => $data['os_version'] ?? null,
            'mac_addresses' => $data['mac_addresses'] ?? [],
            'ip_addresses' => $data['ip_addresses'] ?? [],
            'disks' => $data['disks'] ?? [],
            'monitors' => $data['monitors'] ?? [],
            'agent_version' => $data['agent_version'] ?? $device->agent_version,
            'specs_updated_at' => now(),
            'last_seen_at' => now(),
        ])->save();
    }
}
