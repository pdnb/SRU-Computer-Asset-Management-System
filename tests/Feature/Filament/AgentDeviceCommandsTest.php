<?php

namespace Tests\Feature\Filament;

use App\Enums\AgentCommandStatus;
use App\Enums\AgentCommandType;
use App\Filament\Resources\AgentDevices\Pages\ListAgentDevices;
use App\Filament\Resources\AgentDevices\Pages\ViewAgentDevice;
use App\Filament\Resources\AgentDevices\RelationManagers\CommandsRelationManager;
use App\Models\AgentCommand;
use App\Models\AgentDevice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AgentDeviceCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_restart_device_from_view_page(): void
    {
        $admin = User::factory()->admin()->create();
        $device = AgentDevice::factory()->create();

        Livewire::actingAs($admin)
            ->test(ViewAgentDevice::class, ['record' => $device->getRouteKey()])
            ->callAction('command_restart', ['delay_seconds' => 30])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('agent_commands', [
            'agent_device_id' => $device->id,
            'type' => AgentCommandType::Restart->value,
            'status' => AgentCommandStatus::Pending->value,
            'issued_by' => $admin->id,
        ]);
    }

    public function test_admin_can_send_message(): void
    {
        $admin = User::factory()->admin()->create();
        $device = AgentDevice::factory()->create();

        Livewire::actingAs($admin)
            ->test(ViewAgentDevice::class, ['record' => $device->getRouteKey()])
            ->callAction('command_message', ['message' => 'กรุณาบันทึกงาน'])
            ->assertHasNoActionErrors();

        $this->assertSame('กรุณาบันทึกงาน', AgentCommand::first()->payload['message']);
    }

    public function test_staff_cannot_see_command_actions(): void
    {
        $staff = User::factory()->staff()->create();
        $device = AgentDevice::factory()->create();

        Livewire::actingAs($staff)
            ->test(ViewAgentDevice::class, ['record' => $device->getRouteKey()])
            ->assertActionHidden('command_restart')
            ->assertActionHidden('command_shutdown');
    }

    public function test_online_device_hides_wake_and_offline_device_hides_lock(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(ViewAgentDevice::class, ['record' => AgentDevice::factory()->create()->getRouteKey()])
            ->assertActionVisible('command_lock')
            ->assertActionHidden('command_wake');

        Livewire::actingAs($admin)
            ->test(ViewAgentDevice::class, ['record' => AgentDevice::factory()->offline()->create()->getRouteKey()])
            ->assertActionHidden('command_lock')
            ->assertActionVisible('command_wake');
    }

    public function test_bulk_shutdown_skips_offline_devices(): void
    {
        $admin = User::factory()->admin()->create();
        $online = AgentDevice::factory()->count(2)->create();
        $offline = AgentDevice::factory()->offline()->create();

        Livewire::actingAs($admin)
            ->test(ListAgentDevices::class)
            ->callTableBulkAction('bulk_shutdown', [...$online, $offline], ['delay_seconds' => 60])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame(2, AgentCommand::count());
        $this->assertDatabaseMissing('agent_commands', ['agent_device_id' => $offline->id]);
    }

    public function test_history_lists_commands_and_admin_can_cancel_pending(): void
    {
        $admin = User::factory()->admin()->create();
        $device = AgentDevice::factory()->create();
        $command = AgentCommand::factory()->create(['agent_device_id' => $device->id, 'issued_by' => $admin->id]);

        Livewire::actingAs($admin)
            ->test(CommandsRelationManager::class, ['ownerRecord' => $device, 'pageClass' => ViewAgentDevice::class])
            ->assertCanSeeTableRecords([$command])
            ->callTableAction('cancel', $command)
            ->assertHasNoTableActionErrors();

        $this->assertSame(AgentCommandStatus::Cancelled, $command->fresh()->status);
    }
}
