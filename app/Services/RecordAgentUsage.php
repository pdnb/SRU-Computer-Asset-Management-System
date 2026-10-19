<?php

namespace App\Services;

use App\Models\AgentAppUsageHour;
use App\Models\AgentDevice;
use App\Models\AgentUsageHour;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * นับสถิติการใช้งานรายชั่วโมงจาก heartbeat
 *
 * แต่ละ heartbeat แทนช่วงเวลา "ตั้งแต่ heartbeat ก่อนหน้า" ไม่เกินรอบ heartbeat ปกติ
 * (เครื่องที่ดับไปนานแล้วเปิดใหม่ จะไม่ถูกนับช่วงที่ดับ) และแต่ละชั่วโมงไม่เกิน 60 นาที
 * ใช้งาน (in use) = มีผู้ใช้ล็อกอินและหน้าจอไม่ล็อก
 */
class RecordAgentUsage
{
    public const MINUTES_PER_HOUR = 60;

    /**
     * @param  array{cpu_percent?: float|null, session_state?: string|null, logged_in_user?: string|null, apps?: array<int, array{exe: string, name?: string|null}>|null}  $data
     */
    public static function record(AgentDevice $device, ?Carbon $previousHeartbeatAt, array $data): void
    {
        $now = now();
        $minutes = self::minutesSince($previousHeartbeatAt, $now);

        if ($minutes === 0) {
            return;
        }

        $inUse = self::isInUse($data);
        $hour = $now->copy()->startOfHour();
        $roomId = $device->asset?->currentDesk()?->room_id;

        DB::transaction(function () use ($device, $hour, $roomId, $minutes, $inUse, $data) {
            self::addDeviceMinutes($device, $hour, $roomId, $minutes, $inUse, $data['cpu_percent'] ?? null);

            if ($inUse && ! empty($data['apps'])) {
                self::addAppMinutes($device, $hour, $roomId, $minutes, $data['apps']);
            }
        });
    }

    public static function minutesSince(?Carbon $previousHeartbeatAt, Carbon $now): int
    {
        $interval = max(1, (int) round(config('agent.intervals.heartbeat') / 60));

        if ($previousHeartbeatAt === null) {
            return $interval;
        }

        $gap = (int) round($previousHeartbeatAt->diffInSeconds($now, true) / 60);

        return min($interval, $gap);
    }

    /**
     * agent 1.2+ ส่ง session_state; รุ่นก่อนหน้าใช้ "มีผู้ใช้ล็อกอิน" แทน
     *
     * @param  array{session_state?: string|null, logged_in_user?: string|null}  $data
     */
    public static function isInUse(array $data): bool
    {
        if (isset($data['session_state'])) {
            return $data['session_state'] === 'active';
        }

        return filled($data['logged_in_user'] ?? null);
    }

    private static function addDeviceMinutes(AgentDevice $device, Carbon $hour, ?int $roomId, int $minutes, bool $inUse, ?float $cpu): void
    {
        $row = AgentUsageHour::query()
            ->where('agent_device_id', $device->id)
            ->where('hour', $hour)
            ->lockForUpdate()
            ->first()
            ?? new AgentUsageHour(['agent_device_id' => $device->id, 'hour' => $hour, 'powered_minutes' => 0, 'in_use_minutes' => 0, 'samples' => 0]);

        $cpuAvg = $row->cpu_avg;
        if ($cpu !== null) {
            $cpuAvg = $cpuAvg === null ? $cpu : (($cpuAvg * $row->samples) + $cpu) / ($row->samples + 1);
        }

        $row->fill([
            'room_id' => $roomId ?? $row->room_id,
            'powered_minutes' => min(self::MINUTES_PER_HOUR, $row->powered_minutes + $minutes),
            'in_use_minutes' => min(self::MINUTES_PER_HOUR, $row->in_use_minutes + ($inUse ? $minutes : 0)),
            'cpu_avg' => $cpuAvg === null ? null : round($cpuAvg, 2),
            'samples' => $row->samples + 1,
        ])->save();
    }

    /**
     * @param  array<int, array{exe: string, name?: string|null}>  $apps
     */
    private static function addAppMinutes(AgentDevice $device, Carbon $hour, ?int $roomId, int $minutes, array $apps): void
    {
        $names = collect($apps)
            ->mapWithKeys(fn (array $app) => [mb_strtolower(mb_substr(trim($app['exe']), 0, 150)) => trim($app['name'] ?? '') ?: $app['exe']])
            ->filter(fn ($name, $key) => $key !== '');

        if ($names->isEmpty()) {
            return;
        }

        $existing = AgentAppUsageHour::query()
            ->where('agent_device_id', $device->id)
            ->where('hour', $hour)
            ->whereIn('app_key', $names->keys())
            ->pluck('minutes', 'app_key');

        $rows = $names->map(fn (string $name, string $key) => [
            'agent_device_id' => $device->id,
            'room_id' => $roomId,
            'hour' => $hour,
            'app_key' => $key,
            'app_name' => mb_substr($name, 0, 255),
            'minutes' => min(self::MINUTES_PER_HOUR, ($existing[$key] ?? 0) + $minutes),
        ])->values()->all();

        AgentAppUsageHour::query()->upsert($rows, ['agent_device_id', 'hour', 'app_key'], ['room_id', 'app_name', 'minutes']);
    }
}
