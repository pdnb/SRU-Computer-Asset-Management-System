<?php

namespace App\Services;

use App\Models\AgentDevice;

class RecordAgentHeartbeat
{
    /**
     * @param  array{cpu_percent?: float|null, ram_percent?: float|null, disk_free_percent?: float|null, uptime_seconds?: int|null, logged_in_user?: string|null, session_state?: string|null, apps?: array<int, array{exe: string, name?: string|null}>|null, ip_addresses?: array<int, string>|null, agent_version?: string|null}  $data
     */
    public static function record(AgentDevice $device, array $data): void
    {
        $previousHeartbeatAt = $device->last_heartbeat_at;

        $device->forceFill([
            'last_seen_at' => now(),
            'last_heartbeat_at' => now(),
            'logged_in_user' => $data['logged_in_user'] ?? null,
            'ip_addresses' => $data['ip_addresses'] ?? $device->ip_addresses,
            'agent_version' => $data['agent_version'] ?? $device->agent_version,
        ])->save();

        $device->metrics()->create([
            'cpu_percent' => $data['cpu_percent'] ?? null,
            'ram_percent' => $data['ram_percent'] ?? null,
            'disk_free_percent' => $data['disk_free_percent'] ?? null,
            'uptime_seconds' => $data['uptime_seconds'] ?? null,
            'session_state' => $data['session_state'] ?? null,
            'recorded_at' => now(),
        ]);

        RecordAgentUsage::record($device, $previousHeartbeatAt, $data);
    }
}
