<?php

namespace Tests\Feature\Agent;

use App\Models\AgentAppUsageHour;
use App\Models\AgentDevice;
use App\Models\AgentUsageHour;
use App\Models\Asset;
use App\Models\Desk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AgentUsageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['agent.intervals.heartbeat' => 300]);
        Carbon::setTestNow('2026-10-19 10:00:00');
    }

    private function heartbeat(array $payload = []): void
    {
        $this->withToken('tok')
            ->postJson(route('agent.heartbeat'), $payload + ['cpu_percent' => 20])
            ->assertNoContent();
    }

    private function hourRow(AgentDevice $device): ?AgentUsageHour
    {
        return AgentUsageHour::query()->where('agent_device_id', $device->id)->first();
    }

    public function test_first_heartbeat_counts_one_interval(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create(['last_heartbeat_at' => null]);

        $this->heartbeat(['session_state' => 'active']);

        $row = $this->hourRow($device);
        $this->assertSame('2026-10-19 10:00:00', $row->hour->format('Y-m-d H:i:s'));
        $this->assertSame(5, $row->powered_minutes);
        $this->assertSame(5, $row->in_use_minutes);
        $this->assertSame(20.0, $row->cpu_avg);
    }

    public function test_consecutive_heartbeats_accumulate_and_average_cpu(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create(['last_heartbeat_at' => null]);

        $this->heartbeat(['session_state' => 'active', 'cpu_percent' => 10]);
        Carbon::setTestNow('2026-10-19 10:05:00');
        $this->heartbeat(['session_state' => 'locked', 'cpu_percent' => 30]);

        $row = $this->hourRow($device);
        $this->assertSame(10, $row->powered_minutes);
        $this->assertSame(5, $row->in_use_minutes);
        $this->assertSame(20.0, $row->cpu_avg);
        $this->assertSame(2, $row->samples);
    }

    public function test_long_gap_is_capped_to_one_interval(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create(['last_heartbeat_at' => now()->subHours(3)]);

        $this->heartbeat(['session_state' => 'active']);

        $this->assertSame(5, $this->hourRow($device)->powered_minutes);
    }

    public function test_short_gap_counts_actual_minutes(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create(['last_heartbeat_at' => now()->subMinutes(2)]);

        $this->heartbeat(['session_state' => 'active']);

        $this->assertSame(2, $this->hourRow($device)->powered_minutes);
    }

    public function test_minutes_are_capped_at_sixty_per_hour(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create(['last_heartbeat_at' => now()->subMinutes(5)]);
        AgentUsageHour::create(['agent_device_id' => $device->id, 'hour' => '2026-10-19 10:00:00', 'powered_minutes' => 58, 'in_use_minutes' => 58, 'samples' => 12]);

        $this->heartbeat(['session_state' => 'active']);

        $row = $this->hourRow($device);
        $this->assertSame(60, $row->powered_minutes);
        $this->assertSame(60, $row->in_use_minutes);
    }

    public function test_no_user_counts_powered_only(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create(['last_heartbeat_at' => null]);

        $this->heartbeat(['session_state' => 'none', 'apps' => [['exe' => 'chrome.exe', 'name' => 'Google Chrome']]]);

        $this->assertSame(0, $this->hourRow($device)->in_use_minutes);
        $this->assertSame(0, AgentAppUsageHour::count());
    }

    public function test_older_agent_without_session_state_uses_logged_in_user(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create(['last_heartbeat_at' => null]);

        $this->heartbeat(['logged_in_user' => 'SRU\\student']);

        $this->assertSame(5, $this->hourRow($device)->in_use_minutes);
    }

    public function test_apps_are_counted_when_session_active(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create(['last_heartbeat_at' => null]);

        $this->heartbeat(['session_state' => 'active', 'apps' => [
            ['exe' => 'CHROME.EXE', 'name' => 'Google Chrome'],
            ['exe' => 'chrome.exe', 'name' => 'Google Chrome'],
            ['exe' => 'WINWORD.EXE', 'name' => 'Microsoft Word'],
        ]]);
        Carbon::setTestNow('2026-10-19 10:05:00');
        $this->heartbeat(['session_state' => 'active', 'apps' => [['exe' => 'chrome.exe', 'name' => 'Google Chrome']]]);

        $apps = AgentAppUsageHour::query()->where('agent_device_id', $device->id)->pluck('minutes', 'app_key')->all();
        $this->assertSame(['chrome.exe' => 10, 'winword.exe' => 5], collect($apps)->sortKeys()->all());
        $this->assertSame('Google Chrome', AgentAppUsageHour::where('app_key', 'chrome.exe')->value('app_name'));
    }

    public function test_room_snapshot_is_stored(): void
    {
        $asset = Asset::factory()->caseUnit()->create();
        $desk = Desk::factory()->create(['case_asset_id' => $asset->id]);
        $device = AgentDevice::factory()->withToken('tok')->create(['asset_id' => $asset->id, 'last_heartbeat_at' => null]);

        $this->heartbeat(['session_state' => 'active', 'apps' => [['exe' => 'code.exe', 'name' => 'VS Code']]]);

        $this->assertSame($desk->room_id, $this->hourRow($device)->room_id);
        $this->assertSame($desk->room_id, AgentAppUsageHour::first()->room_id);
    }

    public function test_heartbeat_rejects_invalid_session_state(): void
    {
        AgentDevice::factory()->withToken('tok')->create();

        $this->withToken('tok')->postJson(route('agent.heartbeat'), ['session_state' => 'sleeping'])
            ->assertJsonValidationErrors('session_state');
    }
}
