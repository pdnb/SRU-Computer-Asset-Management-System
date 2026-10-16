<?php

namespace Tests\Feature\Agent;

use App\Enums\AgentCommandStatus;
use App\Enums\AgentCommandType;
use App\Models\AgentCommand;
use App\Models\AgentDevice;
use App\Models\User;
use App\Services\IssueAgentCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AgentCommandApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_poll_returns_pending_commands_once_and_marks_them_sent(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create();
        $command = AgentCommand::factory()->create([
            'agent_device_id' => $device->id,
            'type' => AgentCommandType::Message,
            'payload' => ['message' => 'สวัสดี'],
        ]);
        AgentCommand::factory()->create();

        $this->withToken('tok')->getJson(route('agent.commands'))
            ->assertOk()
            ->assertJsonCount(1, 'commands')
            ->assertJsonPath('commands.0.id', $command->id)
            ->assertJsonPath('commands.0.type', 'message')
            ->assertJsonPath('commands.0.payload.message', 'สวัสดี')
            ->assertJsonPath('poll_seconds', 15);

        $command->refresh();
        $this->assertSame(AgentCommandStatus::Sent, $command->status);
        $this->assertNotNull($command->delivered_at);

        $this->withToken('tok')->getJson(route('agent.commands'))->assertJsonCount(0, 'commands');
    }

    public function test_empty_payload_is_serialized_as_object(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create();
        AgentCommand::factory()->create(['agent_device_id' => $device->id, 'payload' => []]);

        $response = $this->withToken('tok')->getJson(route('agent.commands'));

        $this->assertStringContainsString('"payload":{}', $response->getContent());
    }

    public function test_expired_commands_are_not_delivered(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create();
        $command = AgentCommand::factory()->expired()->create(['agent_device_id' => $device->id]);

        $this->withToken('tok')->getJson(route('agent.commands'))->assertJsonCount(0, 'commands');

        $this->assertSame(AgentCommandStatus::Expired, $command->fresh()->status);
    }

    public function test_commands_endpoint_requires_token(): void
    {
        $this->getJson(route('agent.commands'))->assertUnauthorized();
    }

    public function test_agent_reports_command_result(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create();
        $command = AgentCommand::factory()->sent()->create(['agent_device_id' => $device->id]);

        $this->withToken('tok')
            ->postJson(route('agent.commands.result', $command->id), ['success' => true, 'message' => 'locked'])
            ->assertNoContent();

        $command->refresh();
        $this->assertSame(AgentCommandStatus::Succeeded, $command->status);
        $this->assertSame('locked', $command->result);
        $this->assertNotNull($command->completed_at);
    }

    public function test_failed_result_is_recorded(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create();
        $command = AgentCommand::factory()->sent()->create(['agent_device_id' => $device->id]);

        $this->withToken('tok')
            ->postJson(route('agent.commands.result', $command->id), ['success' => false, 'message' => 'no session'])
            ->assertNoContent();

        $this->assertSame(AgentCommandStatus::Failed, $command->fresh()->status);
    }

    public function test_device_cannot_report_another_devices_command(): void
    {
        AgentDevice::factory()->withToken('tok')->create();
        $other = AgentCommand::factory()->sent()->create();

        $this->withToken('tok')
            ->postJson(route('agent.commands.result', $other->id), ['success' => true])
            ->assertNotFound();
    }

    public function test_result_for_command_not_sent_is_rejected(): void
    {
        $device = AgentDevice::factory()->withToken('tok')->create();
        $command = AgentCommand::factory()->create(['agent_device_id' => $device->id]);

        $this->withToken('tok')
            ->postJson(route('agent.commands.result', $command->id), ['success' => true])
            ->assertConflict();
    }

    public function test_admin_issues_command_with_clamped_delay(): void
    {
        $admin = User::factory()->admin()->create();
        $device = AgentDevice::factory()->create();

        $command = IssueAgentCommand::issue($device, AgentCommandType::Restart, $admin, ['delay_seconds' => 99999]);

        $this->assertSame(AgentCommandStatus::Pending, $command->status);
        $this->assertSame(IssueAgentCommand::MAX_DELAY_SECONDS, $command->payload['delay_seconds']);
        $this->assertSame($admin->id, $command->issued_by);
        $this->assertTrue($command->expires_at->isFuture());
    }

    public function test_non_admin_cannot_issue_command(): void
    {
        $this->expectException(RuntimeException::class);

        IssueAgentCommand::issue(AgentDevice::factory()->create(), AgentCommandType::Lock, User::factory()->staff()->create());
    }

    public function test_cannot_issue_to_revoked_device(): void
    {
        $this->expectException(RuntimeException::class);

        IssueAgentCommand::issue(AgentDevice::factory()->revoked()->create(), AgentCommandType::Lock, User::factory()->admin()->create());
    }

    public function test_message_requires_text(): void
    {
        $this->expectException(RuntimeException::class);

        IssueAgentCommand::issue(AgentDevice::factory()->create(), AgentCommandType::Message, User::factory()->admin()->create(), ['message' => '  ']);
    }

    public function test_wake_is_relayed_through_online_device_on_same_subnet(): void
    {
        $admin = User::factory()->admin()->create();
        $target = AgentDevice::factory()->offline()->create([
            'ip_addresses' => ['10.1.2.20'],
            'mac_addresses' => ['AA:BB:CC:DD:EE:01'],
        ]);
        AgentDevice::factory()->create(['ip_addresses' => ['10.1.3.5']]);
        $relay = AgentDevice::factory()->create(['ip_addresses' => ['10.1.2.30']]);

        $command = IssueAgentCommand::issue($target, AgentCommandType::Wake, $admin);

        $this->assertSame($relay->id, $command->agent_device_id);
        $this->assertSame($target->id, $command->target_device_id);
        $this->assertSame(['AA:BB:CC:DD:EE:01'], $command->payload['mac_addresses']);
    }

    public function test_wake_fails_without_relay_on_same_subnet(): void
    {
        $target = AgentDevice::factory()->offline()->create([
            'ip_addresses' => ['10.1.2.20'],
            'mac_addresses' => ['AA:BB:CC:DD:EE:01'],
        ]);
        AgentDevice::factory()->create(['ip_addresses' => ['192.168.1.5']]);

        $this->expectExceptionMessage('ไม่มีเครื่องออนไลน์ในวงเครือข่ายเดียวกันสำหรับปลุกเครื่อง');

        IssueAgentCommand::issue($target, AgentCommandType::Wake, User::factory()->admin()->create());
    }

    public function test_wake_rejected_for_online_device(): void
    {
        $this->expectExceptionMessage('เครื่องนี้เปิดอยู่แล้ว');

        IssueAgentCommand::issue(AgentDevice::factory()->create(['mac_addresses' => ['AA:BB:CC:DD:EE:01']]), AgentCommandType::Wake, User::factory()->admin()->create());
    }
}
