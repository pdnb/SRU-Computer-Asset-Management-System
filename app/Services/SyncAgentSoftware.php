<?php

namespace App\Services;

use App\Models\AgentDevice;
use Illuminate\Support\Facades\DB;

/** แทนที่รายการซอฟต์แวร์ของเครื่องทั้งชุดด้วยรายการล่าสุดจาก agent */
class SyncAgentSoftware
{
    /**
     * @param  array<int, array{name: string, version?: string|null, publisher?: string|null, install_date?: string|null}>  $items
     */
    public static function sync(AgentDevice $device, array $items): int
    {
        $rows = collect($items)
            ->unique(fn (array $item) => mb_strtolower($item['name']).'|'.($item['version'] ?? ''))
            ->map(fn (array $item) => [
                'agent_device_id' => $device->id,
                'name' => $item['name'],
                'version' => $item['version'] ?? null,
                'publisher' => $item['publisher'] ?? null,
                'install_date' => $item['install_date'] ?? null,
            ])
            ->values();

        DB::transaction(function () use ($device, $rows) {
            $device->software()->delete();

            foreach ($rows->chunk(500) as $chunk) {
                $device->software()->insert($chunk->all());
            }

            $device->forceFill([
                'software_updated_at' => now(),
                'last_seen_at' => now(),
            ])->save();
        });

        return $rows->count();
    }
}
