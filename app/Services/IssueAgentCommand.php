<?php

namespace App\Services;

use App\Enums\AgentCommandStatus;
use App\Enums\AgentCommandType;
use App\Models\AgentCommand;
use App\Models\AgentDevice;
use App\Models\User;
use RuntimeException;

/**
 * ผู้ดูแลระบบสั่งงานเครื่องจากระยะไกล — สร้างคำสั่งรอให้ agent ดึงไปทำ
 *
 * Wake-on-LAN: เครื่องที่ดับอยู่รับคำสั่งเองไม่ได้ จึงส่งคำสั่งให้เครื่องที่ออนไลน์
 * ในวงเครือข่าย /24 เดียวกันเป็นตัวกลางส่ง magic packet แทน
 */
class IssueAgentCommand
{
    public const MAX_DELAY_SECONDS = 600;

    /**
     * @param  array{message?: string|null, delay_seconds?: int|null}  $payload
     */
    public static function issue(AgentDevice $device, AgentCommandType $type, User $issuedBy, array $payload = []): AgentCommand
    {
        if (! $issuedBy->isAdmin()) {
            throw new RuntimeException('เฉพาะผู้ดูแลระบบเท่านั้นที่สั่งงานเครื่องได้');
        }

        if ($device->isRevoked()) {
            throw new RuntimeException('เครื่องนี้ถูกเพิกถอนสิทธิ์แล้ว');
        }

        $data = self::buildPayload($type, $payload);
        $executor = $device;
        $target = null;

        if ($type === AgentCommandType::Wake) {
            if ($device->isOnline()) {
                throw new RuntimeException('เครื่องนี้เปิดอยู่แล้ว');
            }

            if (empty($device->mac_addresses)) {
                throw new RuntimeException('ไม่มีข้อมูล MAC address ของเครื่องนี้');
            }

            $executor = self::findWakeRelay($device)
                ?? throw new RuntimeException('ไม่มีเครื่องออนไลน์ในวงเครือข่ายเดียวกันสำหรับปลุกเครื่อง');
            $target = $device;
            $data['mac_addresses'] = $device->mac_addresses;
        }

        return AgentCommand::create([
            'agent_device_id' => $executor->id,
            'target_device_id' => $target?->id,
            'type' => $type,
            'payload' => $data,
            'status' => AgentCommandStatus::Pending,
            'issued_by' => $issuedBy->id,
            'expires_at' => now()->addMinutes((int) config('agent.command_ttl_minutes')),
        ]);
    }

    /**
     * @param  array{message?: string|null, delay_seconds?: int|null}  $payload
     * @return array<string, mixed>
     */
    private static function buildPayload(AgentCommandType $type, array $payload): array
    {
        $data = [];

        if ($type === AgentCommandType::Message) {
            $message = trim((string) ($payload['message'] ?? ''));

            if ($message === '' || mb_strlen($message) > 500) {
                throw new RuntimeException('ข้อความต้องมี 1–500 ตัวอักษร');
            }

            $data['message'] = $message;
        }

        if ($type->hasDelay()) {
            $data['delay_seconds'] = max(0, min(self::MAX_DELAY_SECONDS, (int) ($payload['delay_seconds'] ?? 60)));
        }

        return $data;
    }

    /** หาเครื่องที่ออนไลน์อยู่และมี IP ในวง /24 เดียวกับ IP ล่าสุดของเครื่องเป้าหมาย */
    public static function findWakeRelay(AgentDevice $target): ?AgentDevice
    {
        $prefixes = $target->subnetPrefixes();

        if ($prefixes === []) {
            return null;
        }

        return AgentDevice::query()
            ->online()
            ->whereKeyNot($target->id)
            ->latest('last_seen_at')
            ->get()
            ->first(fn (AgentDevice $candidate) => array_intersect($prefixes, $candidate->subnetPrefixes()) !== []);
    }
}
