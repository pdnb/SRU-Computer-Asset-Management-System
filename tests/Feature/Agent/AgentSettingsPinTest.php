<?php

namespace Tests\Feature\Agent;

use App\Models\AgentDevice;
use App\Models\Asset;
use App\Models\User;
use App\Services\AgentSettingsPin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AgentSettingsPinTest extends TestCase
{
    use RefreshDatabase;

    public function test_hash_round_trips_and_uses_pbkdf2_format(): void
    {
        $hash = AgentSettingsPin::makeHash('2468');

        $this->assertMatchesRegularExpression('/^pbkdf2-sha256\$100000\$[A-Za-z0-9+\/=]+\$[A-Za-z0-9+\/=]+$/', $hash);
        $this->assertTrue(AgentSettingsPin::verify('2468', $hash));
        $this->assertFalse(AgentSettingsPin::verify('2469', $hash));
        $this->assertFalse(AgentSettingsPin::verify('2468', 'garbage'));
    }

    /** ค่าเดียวกับที่ใช้ทดสอบฝั่ง agent (.NET) เพื่อยืนยันว่าสองฝั่งคำนวณตรงกัน */
    public function test_known_vector_matches_agent_fixture(): void
    {
        $this->assertSame(
            'pbkdf2-sha256$1000$MDEyMzQ1Njc4OWFiY2RlZg==$'.base64_encode(hash_pbkdf2('sha256', '2468', '0123456789abcdef', 1000, 32, true)),
            AgentSettingsPin::makeHash('2468', '0123456789abcdef', 1000),
        );
    }

    public function test_admin_sets_pin_and_metadata(): void
    {
        $admin = User::factory()->admin()->create();

        AgentSettingsPin::set('123456', $admin);

        $this->assertTrue(AgentSettingsPin::verify('123456', AgentSettingsPin::hash()));
        $this->assertSame($admin->id, AgentSettingsPin::updatedBy()->id);
        $this->assertNotNull(AgentSettingsPin::updatedAt());
    }

    public function test_non_admin_cannot_set_pin(): void
    {
        $this->expectException(RuntimeException::class);

        AgentSettingsPin::set('1234', User::factory()->staff()->create());
    }

    public function test_pin_must_be_four_to_eight_digits(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['123', '123456789', '12a4', ''] as $bad) {
            try {
                AgentSettingsPin::set($bad, $admin);
                $this->fail("PIN '{$bad}' should be rejected");
            } catch (RuntimeException) {
                $this->assertNull(AgentSettingsPin::hash());
            }
        }
    }

    public function test_commands_response_includes_pin_hash_and_device_info(): void
    {
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'SRU-001']);
        AgentDevice::factory()->withToken('tok')->create(['asset_id' => $asset->id, 'hostname' => 'LAB-01']);
        AgentSettingsPin::set('2468', User::factory()->admin()->create());

        $this->withToken('tok')->getJson(route('agent.commands'))
            ->assertOk()
            ->assertJsonPath('settings_pin_hash', AgentSettingsPin::hash())
            ->assertJsonPath('device.hostname', 'LAB-01')
            ->assertJsonPath('device.asset_code', 'SRU-001')
            ->assertJsonPath('device.asset_linked', true);
    }

    public function test_commands_response_without_pin_and_unlinked(): void
    {
        AgentDevice::factory()->withToken('tok')->create(['asset_code_reported' => 'TYPO-1']);

        $this->withToken('tok')->getJson(route('agent.commands'))
            ->assertJsonPath('settings_pin_hash', null)
            ->assertJsonPath('device.asset_code', 'TYPO-1')
            ->assertJsonPath('device.asset_linked', false);
    }

    public function test_change_asset_code_relinks_device(): void
    {
        $old = Asset::factory()->caseUnit()->create(['asset_code' => 'OLD-1']);
        $new = Asset::factory()->caseUnit()->create(['asset_code' => 'NEW-1']);
        $device = AgentDevice::factory()->withToken('tok')->create(['asset_id' => $old->id, 'asset_code_reported' => 'OLD-1']);

        $this->withToken('tok')->putJson(route('agent.asset-code'), ['asset_code' => ' NEW-1 '])
            ->assertOk()
            ->assertJsonPath('asset_code', 'NEW-1')
            ->assertJsonPath('asset_linked', true);

        $device->refresh();
        $this->assertSame($new->id, $device->asset_id);
        $this->assertSame('NEW-1', $device->asset_code_reported);
    }

    public function test_change_asset_code_rejects_unknown_or_monitor_code(): void
    {
        Asset::factory()->monitor()->create(['asset_code' => 'MON-1']);
        AgentDevice::factory()->withToken('tok')->create();

        $this->withToken('tok')->putJson(route('agent.asset-code'), ['asset_code' => 'NOPE'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'ไม่พบรหัสครุภัณฑ์นี้ในระบบ (ต้องเป็นครุภัณฑ์ประเภทเคส)');

        $this->withToken('tok')->putJson(route('agent.asset-code'), ['asset_code' => 'MON-1'])
            ->assertUnprocessable();
    }

    public function test_change_asset_code_rejects_code_linked_to_another_device(): void
    {
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'SRU-9']);
        AgentDevice::factory()->create(['asset_id' => $asset->id, 'hostname' => 'LAB-OTHER']);
        AgentDevice::factory()->withToken('tok')->create();

        $this->withToken('tok')->putJson(route('agent.asset-code'), ['asset_code' => 'SRU-9'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'ครุภัณฑ์นี้ผูกกับเครื่อง LAB-OTHER อยู่แล้ว');
    }

    public function test_change_asset_code_takes_over_from_revoked_device(): void
    {
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'SRU-9']);
        $revoked = AgentDevice::factory()->revoked()->create(['asset_id' => $asset->id]);
        $device = AgentDevice::factory()->withToken('tok')->create();

        $this->withToken('tok')->putJson(route('agent.asset-code'), ['asset_code' => 'SRU-9'])->assertOk();

        $this->assertSame($asset->id, $device->fresh()->asset_id);
        $this->assertNull($revoked->fresh()->asset_id);
    }

    public function test_change_asset_code_requires_token(): void
    {
        $this->putJson(route('agent.asset-code'), ['asset_code' => 'X'])->assertUnauthorized();
    }

    public function test_re_enroll_with_changed_code_clears_stale_link(): void
    {
        config(['agent.enrollment_key' => 'key']);
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'OLD-1']);
        $device = AgentDevice::factory()->create(['asset_id' => $asset->id, 'asset_code_reported' => 'OLD-1', 'bios_serial' => 'SER1']);

        $this->postJson(route('agent.enroll'), ['asset_code' => 'TYPO', 'hostname' => 'PC', 'bios_serial' => 'SER1'], ['X-Enrollment-Key' => 'key'])
            ->assertJsonPath('asset_linked', false);

        $this->assertNull($device->fresh()->asset_id);
    }

    public function test_re_enroll_with_same_code_keeps_manual_link(): void
    {
        config(['agent.enrollment_key' => 'key']);
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'REAL-1']);
        $device = AgentDevice::factory()->create(['asset_id' => $asset->id, 'asset_code_reported' => 'TYPO', 'bios_serial' => 'SER1']);

        $this->postJson(route('agent.enroll'), ['asset_code' => 'TYPO', 'hostname' => 'PC', 'bios_serial' => 'SER1'], ['X-Enrollment-Key' => 'key'])
            ->assertJsonPath('asset_linked', true);

        $this->assertSame($asset->id, $device->fresh()->asset_id);
    }
}
