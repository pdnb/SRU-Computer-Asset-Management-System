<?php

namespace Tests\Feature\Agent;

use App\Models\AgentDevice;
use App\Models\AgentMetric;
use App\Models\Asset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AgentApiTest extends TestCase
{
    use RefreshDatabase;

    private const ENROLLMENT_KEY = 'test-enrollment-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['agent.enrollment_key' => self::ENROLLMENT_KEY]);
    }

    private function enroll(array $payload, string $key = self::ENROLLMENT_KEY): TestResponse
    {
        return $this->postJson(route('agent.enroll'), $payload, ['X-Enrollment-Key' => $key]);
    }

    public function test_enroll_links_case_asset_by_asset_code_and_returns_token(): void
    {
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'SRU-001']);

        $response = $this->enroll([
            'asset_code' => 'SRU-001',
            'hostname' => 'LAB1-PC01',
            'bios_serial' => 'ABC123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('asset_linked', true)
            ->assertJsonStructure(['device_id', 'token', 'intervals' => ['heartbeat', 'specs', 'software']]);

        $device = AgentDevice::first();
        $this->assertSame($asset->id, $device->asset_id);
        $this->assertSame(AgentDevice::hashToken($response->json('token')), $device->token_hash);
    }

    public function test_enroll_rejects_wrong_key(): void
    {
        $this->enroll(['asset_code' => 'X', 'hostname' => 'PC'], 'wrong')->assertUnauthorized();

        $this->assertDatabaseCount('agent_devices', 0);
    }

    public function test_enroll_rejects_when_no_key_configured(): void
    {
        config(['agent.enrollment_key' => null]);

        $this->enroll(['asset_code' => 'X', 'hostname' => 'PC'], '')->assertUnauthorized();
    }

    public function test_enroll_with_unknown_asset_code_creates_unlinked_device(): void
    {
        $this->enroll(['asset_code' => 'NOPE', 'hostname' => 'PC'])
            ->assertCreated()
            ->assertJsonPath('asset_linked', false);

        $this->assertDatabaseHas('agent_devices', ['asset_code_reported' => 'NOPE', 'asset_id' => null]);
    }

    public function test_enroll_does_not_link_monitor_asset(): void
    {
        Asset::factory()->monitor()->create(['asset_code' => 'MON-1']);

        $this->enroll(['asset_code' => 'MON-1', 'hostname' => 'PC'])->assertJsonPath('asset_linked', false);
    }

    public function test_re_enroll_same_bios_serial_rotates_token_on_existing_device(): void
    {
        $first = $this->enroll(['asset_code' => 'A', 'hostname' => 'PC', 'bios_serial' => 'SER1'])->json('token');
        $second = $this->enroll(['asset_code' => 'A', 'hostname' => 'PC-NEW', 'bios_serial' => 'SER1'])->json('token');

        $this->assertDatabaseCount('agent_devices', 1);
        $this->assertNotSame($first, $second);
        $this->assertNull(AgentDevice::findByToken($first));
        $this->assertSame('PC-NEW', AgentDevice::findByToken($second)->hostname);
    }

    public function test_placeholder_bios_serial_is_not_used_to_match_devices(): void
    {
        $this->enroll(['asset_code' => 'A', 'hostname' => 'PC1', 'bios_serial' => 'To be filled by O.E.M.']);
        $this->enroll(['asset_code' => 'B', 'hostname' => 'PC2', 'bios_serial' => 'To be filled by O.E.M.']);

        $this->assertDatabaseCount('agent_devices', 2);
    }

    public function test_asset_already_linked_to_another_device_is_not_taken_over(): void
    {
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'SRU-9']);
        AgentDevice::factory()->create(['asset_id' => $asset->id, 'bios_serial' => 'OLD']);

        $this->enroll(['asset_code' => 'SRU-9', 'hostname' => 'PC', 'bios_serial' => 'NEW'])
            ->assertJsonPath('asset_linked', false);
    }

    public function test_revoked_device_cannot_re_enroll(): void
    {
        AgentDevice::factory()->revoked()->create(['bios_serial' => 'SER1']);

        $this->enroll(['asset_code' => 'A', 'hostname' => 'PC', 'bios_serial' => 'SER1'])->assertForbidden();
    }

    public function test_heartbeat_updates_last_seen_and_records_metric(): void
    {
        $device = AgentDevice::factory()->offline()->withToken('tok')->create();

        $this->withToken('tok')->postJson(route('agent.heartbeat'), [
            'cpu_percent' => 12.5,
            'ram_percent' => 40,
            'disk_free_percent' => 55.1,
            'uptime_seconds' => 3600,
            'logged_in_user' => 'SRU\\student',
            'ip_addresses' => ['10.0.0.5'],
        ])->assertNoContent();

        $device->refresh();
        $this->assertTrue($device->isOnline());
        $this->assertSame('SRU\\student', $device->logged_in_user);
        $this->assertSame(['10.0.0.5'], $device->ip_addresses);
        $this->assertSame(12.5, AgentMetric::first()->cpu_percent);
    }

    public function test_heartbeat_requires_valid_token(): void
    {
        $this->postJson(route('agent.heartbeat'))->assertUnauthorized();
        $this->withToken('nope')->postJson(route('agent.heartbeat'))->assertUnauthorized();
    }

    public function test_revoked_token_is_rejected(): void
    {
        AgentDevice::factory()->revoked()->withToken('tok')->create();

        $this->withToken('tok')->postJson(route('agent.heartbeat'))->assertUnauthorized();
    }

    public function test_heartbeat_validates_percent_range(): void
    {
        AgentDevice::factory()->withToken('tok')->create();

        $this->withToken('tok')->postJson(route('agent.heartbeat'), ['cpu_percent' => 150])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cpu_percent');
    }

    public function test_specs_update_device_hardware(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create();

        $this->withToken('tok')->putJson(route('agent.specs'), [
            'hostname' => 'LAB2-PC10',
            'bios_serial' => 'XYZ',
            'manufacturer' => 'Dell Inc.',
            'model' => 'OptiPlex 7010',
            'cpu' => 'Intel Core i7',
            'ram_mb' => 32768,
            'os_name' => 'Windows 11 Pro',
            'os_version' => '10.0.26100',
            'mac_addresses' => ['AA:BB:CC:DD:EE:FF'],
            'ip_addresses' => ['192.168.1.10'],
            'disks' => [['name' => 'C:', 'size_gb' => 476.3, 'free_gb' => 200.1, 'media_type' => 'SSD']],
            'monitors' => [['manufacturer' => 'DEL', 'model' => 'P2422H', 'serial' => 'M1']],
        ])->assertNoContent();

        $device->refresh();
        $this->assertSame('LAB2-PC10', $device->hostname);
        $this->assertSame(32768, $device->ram_mb);
        $this->assertSame('C:', $device->disks[0]['name']);
        $this->assertSame('P2422H', $device->monitors[0]['model']);
        $this->assertNotNull($device->specs_updated_at);
    }

    public function test_serial_mismatch_is_flagged_without_changing_asset(): void
    {
        $asset = Asset::factory()->caseUnit()->create(['serial_number' => 'ASSET-SN']);
        $device = AgentDevice::factory()->withToken('tok')->create(['asset_id' => $asset->id]);

        $this->withToken('tok')->putJson(route('agent.specs'), ['hostname' => 'PC', 'bios_serial' => 'OTHER-SN'])
            ->assertNoContent();

        $this->assertTrue($device->fresh()->hasSerialMismatch());
        $this->assertSame('ASSET-SN', $asset->fresh()->serial_number);
    }

    public function test_software_inventory_replaces_previous_list(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create();
        $device->software()->create(['name' => 'Old App']);

        $this->withToken('tok')->putJson(route('agent.software'), [
            'items' => [
                ['name' => 'Google Chrome', 'version' => '130.0', 'publisher' => 'Google LLC', 'install_date' => '2026-10-01'],
                ['name' => 'Google Chrome', 'version' => '130.0'],
                ['name' => '7-Zip', 'version' => '24.08'],
            ],
        ])->assertOk()->assertJsonPath('count', 2);

        $this->assertSame(['7-Zip', 'Google Chrome'], $device->software()->orderBy('name')->pluck('name')->all());
        $this->assertNotNull($device->fresh()->software_updated_at);
    }

    public function test_online_and_offline_scopes(): void
    {
        $online = AgentDevice::factory()->create();
        $offline = AgentDevice::factory()->offline()->create();
        $revoked = AgentDevice::factory()->revoked()->create();

        $this->assertSame([$online->id], AgentDevice::online()->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$offline->id, $revoked->id], AgentDevice::offline()->pluck('id')->all());
        $this->assertFalse($revoked->isOnline());
    }

    public function test_old_metrics_are_pruned(): void
    {
        $device = AgentDevice::factory()->create();
        $device->metrics()->create(['cpu_percent' => 1, 'recorded_at' => now()->subDays(60)]);
        $device->metrics()->create(['cpu_percent' => 2, 'recorded_at' => now()]);

        $this->artisan('model:prune', ['--model' => [AgentMetric::class]])->assertSuccessful();

        $this->assertSame([2.0], $device->metrics()->pluck('cpu_percent')->all());
    }
}
