<?php

namespace Tests\Feature\Reports;

use App\Models\AgentAppUsageHour;
use App\Models\AgentDevice;
use App\Models\AgentUsageHour;
use App\Models\Room;
use App\Services\UsageReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsageReportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['agent.opening_hours' => ['days' => [1, 2, 3, 4, 5], 'start' => 8, 'end' => 20]]);
    }

    private function usage(AgentDevice $device, string $hour, int $powered, int $inUse, ?Room $room = null): void
    {
        AgentUsageHour::create([
            'agent_device_id' => $device->id,
            'room_id' => $room?->id,
            'hour' => $hour,
            'powered_minutes' => $powered,
            'in_use_minutes' => $inUse,
            'samples' => 12,
        ]);
    }

    /** จันทร์ 19 ต.ค. 2026 วันเดียว */
    private function monday(?int $buildingId = null, ?int $roomId = null): UsageReportService
    {
        return new UsageReportService(CarbonImmutable::parse('2026-10-19'), CarbonImmutable::parse('2026-10-19'), $buildingId, $roomId);
    }

    public function test_summary_hours_and_utilization(): void
    {
        $a = AgentDevice::factory()->create();
        $b = AgentDevice::factory()->create();
        $this->usage($a, '2026-10-19 09:00:00', 60, 60);
        $this->usage($a, '2026-10-19 10:00:00', 60, 60);
        $this->usage($b, '2026-10-19 09:00:00', 60, 0);
        $this->usage($b, '2026-10-19 22:00:00', 60, 60); // นอกเวลาเปิดบริการ

        $summary = $this->monday()->summary();

        $this->assertSame(2, $summary['devices']);
        $this->assertSame(4.0, $summary['powered_hours']);
        $this->assertSame(3.0, $summary['in_use_hours']);
        // ใช้ในเวลาเปิด 120 นาที ÷ (2 เครื่อง × 12 ชม. × 60) = 8.3%
        $this->assertSame(8.3, $summary['utilization']);
    }

    public function test_heatmap_buckets_by_weekday_and_hour(): void
    {
        $a = AgentDevice::factory()->create();
        $b = AgentDevice::factory()->create();
        $this->usage($a, '2026-10-19 09:00:00', 60, 60);
        $this->usage($b, '2026-10-19 09:00:00', 60, 30);

        $grid = $this->monday()->heatmap();

        $this->assertSame(75.0, $grid[1][9]);
        $this->assertSame(0.0, $grid[1][10]);
        $this->assertSame(0.0, $grid[2][9]);
    }

    public function test_by_room_and_room_filter(): void
    {
        $roomA = Room::factory()->create();
        $roomB = Room::factory()->create();
        $a = AgentDevice::factory()->create();
        $b = AgentDevice::factory()->create();
        $this->usage($a, '2026-10-19 09:00:00', 60, 60, $roomA);
        $this->usage($b, '2026-10-19 09:00:00', 60, 0, $roomB);

        $rows = $this->monday()->byRoom()->keyBy('room_id');
        $this->assertSame(1.0, $rows[$roomA->id]['in_use_hours']);
        $this->assertSame(0.0, $rows[$roomB->id]['in_use_hours']);
        $this->assertSame($roomA->id, $this->monday()->byRoom()->first()['room_id']);

        $filtered = $this->monday(roomId: $roomB->id)->summary();
        $this->assertSame(1, $filtered['devices']);
        $this->assertSame(0.0, $filtered['in_use_hours']);
    }

    public function test_daily_series_covers_every_day_in_range(): void
    {
        $a = AgentDevice::factory()->create();
        $this->usage($a, '2026-10-20 09:00:00', 60, 30);

        $daily = (new UsageReportService(CarbonImmutable::parse('2026-10-19'), CarbonImmutable::parse('2026-10-21')))->daily();

        $this->assertSame(['2026-10-19', '2026-10-20', '2026-10-21'], $daily->pluck('date')->all());
        $this->assertSame([0.0, 0.5, 0.0], $daily->pluck('in_use_hours')->all());
    }

    public function test_least_used_includes_devices_without_usage(): void
    {
        $busy = AgentDevice::factory()->create();
        $idle = AgentDevice::factory()->create();
        $this->usage($busy, '2026-10-19 09:00:00', 60, 60);

        $least = $this->monday()->leastUsedDevices();

        $this->assertSame($idle->id, $least->first()['device_id']);
        $this->assertSame(0.0, $least->first()['in_use_hours']);
    }

    public function test_top_apps_sum_minutes_and_count_devices(): void
    {
        $a = AgentDevice::factory()->create();
        $b = AgentDevice::factory()->create();
        foreach ([[$a, 'chrome.exe', 'Google Chrome', 60], [$b, 'chrome.exe', 'Google Chrome', 30], [$a, 'winword.exe', 'Microsoft Word', 45]] as [$device, $key, $name, $minutes]) {
            AgentAppUsageHour::create(['agent_device_id' => $device->id, 'hour' => '2026-10-19 09:00:00', 'app_key' => $key, 'app_name' => $name, 'minutes' => $minutes]);
        }

        $apps = $this->monday()->topApps();

        $this->assertSame(['Google Chrome', 'Microsoft Word'], $apps->pluck('app_name')->all());
        $this->assertSame(1.5, $apps[0]['hours']);
        $this->assertSame(2, $apps[0]['devices']);
    }

    public function test_device_summary_for_last_thirty_days(): void
    {
        $device = AgentDevice::factory()->create();
        $this->usage($device, now()->subDays(2)->startOfHour()->toDateTimeString(), 60, 30);
        $this->usage($device, now()->subDays(60)->startOfHour()->toDateTimeString(), 60, 60);

        $stats = UsageReportService::forDevice($device);

        $this->assertSame(1.0, $stats['powered_hours']);
        $this->assertSame(0.5, $stats['in_use_hours']);
    }
}
