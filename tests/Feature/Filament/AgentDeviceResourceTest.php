<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\AgentDevices\Pages\ListAgentDevices;
use App\Filament\Resources\AgentDevices\Pages\ViewAgentDevice;
use App\Filament\Resources\Assets\Pages\EditAsset;
use App\Models\AgentDevice;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AgentDeviceResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_shows_devices_and_filters_offline(): void
    {
        $admin = User::factory()->admin()->create();
        $online = AgentDevice::factory()->create(['hostname' => 'ONLINE-PC']);
        $offline = AgentDevice::factory()->offline()->create(['hostname' => 'OFFLINE-PC']);

        Livewire::actingAs($admin)
            ->test(ListAgentDevices::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$online, $offline])
            ->filterTable('connection', 'offline')
            ->assertCanSeeTableRecords([$offline])
            ->assertCanNotSeeTableRecords([$online]);
    }

    public function test_view_page_renders_specs_and_software(): void
    {
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->caseUnit()->create(['serial_number' => 'A1']);
        $device = AgentDevice::factory()->create([
            'asset_id' => $asset->id,
            'bios_serial' => 'B2',
            'disks' => [['name' => 'C:', 'size_gb' => 500, 'free_gb' => 100, 'media_type' => 'SSD']],
            'monitors' => [['manufacturer' => 'DEL', 'model' => 'P2422H', 'serial' => 'M1']],
        ]);
        $device->metrics()->create(['cpu_percent' => 10, 'ram_percent' => 20, 'uptime_seconds' => 90061, 'recorded_at' => now()]);

        Livewire::actingAs($admin)
            ->test(ViewAgentDevice::class, ['record' => $device->getRouteKey()])
            ->assertOk()
            ->assertSee($device->hostname)
            ->assertSee('P2422H')
            ->assertSee('1 วัน 1 ชม. 1 นาที')
            ->assertSee('B2');
    }

    public function test_admin_can_link_asset_and_revoke(): void
    {
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->caseUnit()->create();
        $device = AgentDevice::factory()->create();

        Livewire::actingAs($admin)
            ->test(ViewAgentDevice::class, ['record' => $device->getRouteKey()])
            ->callAction('linkAsset', ['asset_id' => $asset->id])
            ->assertHasNoActionErrors()
            ->callAction('revoke')
            ->assertHasNoActionErrors();

        $device->refresh();
        $this->assertSame($asset->id, $device->asset_id);
        $this->assertTrue($device->isRevoked());
    }

    public function test_asset_edit_page_shows_agent_section(): void
    {
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->caseUnit()->create();
        AgentDevice::factory()->create(['asset_id' => $asset->id, 'hostname' => 'LAB9-PC01']);

        Livewire::actingAs($admin)
            ->test(EditAsset::class, ['record' => $asset->getRouteKey()])
            ->assertOk()
            ->assertSee('ข้อมูลจาก Agent')
            ->assertSee('LAB9-PC01');
    }
}
