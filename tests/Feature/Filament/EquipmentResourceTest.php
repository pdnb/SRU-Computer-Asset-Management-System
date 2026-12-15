<?php

namespace Tests\Feature\Filament;

use App\Enums\AssetStatus;
use App\Enums\EquipmentCategory;
use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EquipmentResourceTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    public function test_admin_can_list_equipment(): void
    {
        $admin = $this->makeAdmin();
        $equipment = Equipment::factory()->printer()->count(2)->create();

        Livewire::actingAs($admin)
            ->test(ListEquipment::class)
            ->assertCanSeeTableRecords($equipment);
    }

    public function test_move_equipment_action_moves_room_logs_movement_and_reloads_page(): void
    {
        $admin = $this->makeAdmin();
        $fromRoom = Room::factory()->create();
        $toRoom = Room::factory()->create();
        $equipment = Equipment::factory()->printer()->create(['room_id' => $fromRoom->id]);

        Livewire::actingAs($admin)
            ->test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
            ->callAction('moveEquipment', data: [
                'place' => "room:{$toRoom->id}",
                'reason' => 'ย้ายไปห้องใหม่',
            ])
            ->assertHasNoActionErrors()
            ->assertRedirect(EquipmentResource::getUrl('edit', ['record' => $equipment]));

        $this->assertSame($toRoom->id, $equipment->fresh()->room_id);
        $this->assertDatabaseHas('equipment_movements', [
            'equipment_id' => $equipment->id,
            'from_room_id' => $fromRoom->id,
            'to_room_id' => $toRoom->id,
            'reason' => 'ย้ายไปห้องใหม่',
        ]);
    }

    public function test_admin_can_create_equipment_with_room(): void
    {
        $admin = $this->makeAdmin();
        $room = Room::factory()->create();

        Livewire::actingAs($admin)
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'NET-0001',
                'category' => EquipmentCategory::Network->value,
                'name' => 'Switch 24 พอร์ต',
                'brand' => 'Cisco',
                'place' => "room:{$room->id}",
                'ip_address' => '192.168.1.10',
                'mac_address' => 'AA:BB:CC:DD:EE:FF',
                'status' => AssetStatus::InService->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $equipment = Equipment::query()->where('asset_code', 'NET-0001')->firstOrFail();

        $this->assertSame(EquipmentCategory::Network, $equipment->category);
        $this->assertSame($room->id, $equipment->room_id);
        $this->assertNotEmpty($equipment->qr_token);
    }

    public function test_admin_can_create_equipment_in_location(): void
    {
        $admin = $this->makeAdmin();
        $location = Location::factory()->serverRoom()->create(['code' => 'SERVER-1']);

        Livewire::actingAs($admin)
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'NET-LOC-1',
                'category' => EquipmentCategory::Network->value,
                'name' => 'Core Switch',
                'place' => "location:{$location->id}",
                'status' => AssetStatus::InService->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $equipment = Equipment::query()->where('asset_code', 'NET-LOC-1')->firstOrFail();

        $this->assertSame($location->id, $equipment->location_id);
        $this->assertNull($equipment->room_id);
        $this->assertSame('SERVER-1', $equipment->placeLabel());
    }

    public function test_create_equipment_defaults_to_storage(): void
    {
        Livewire::actingAs($this->makeAdmin())
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'STORE-1',
                'category' => EquipmentCategory::Other->value,
                'name' => 'ของในคลัง',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $equipment = Equipment::query()->where('asset_code', 'STORE-1')->firstOrFail();

        $this->assertNull($equipment->room_id);
        $this->assertNull($equipment->location_id);
        $this->assertSame('คลัง', $equipment->placeLabel());
    }

    public function test_edit_form_is_filled_with_current_place_and_can_switch_room_to_location(): void
    {
        $room = Room::factory()->create();
        $location = Location::factory()->create();
        $equipment = Equipment::factory()->create(['room_id' => $room->id]);

        Livewire::actingAs($this->makeAdmin())
            ->test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
            ->assertFormSet(['place' => "room:{$room->id}"])
            ->fillForm(['place' => "location:{$location->id}"])
            ->call('save')
            ->assertHasNoFormErrors();

        $equipment->refresh();

        $this->assertNull($equipment->room_id);
        $this->assertSame($location->id, $equipment->location_id);
    }

    public function test_move_equipment_action_moves_to_location_and_to_storage(): void
    {
        $admin = $this->makeAdmin();
        $room = Room::factory()->create();
        $location = Location::factory()->create();
        $equipment = Equipment::factory()->printer()->create(['room_id' => $room->id]);

        Livewire::actingAs($admin)
            ->test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
            ->callAction('moveEquipment', data: ['place' => "location:{$location->id}", 'reason' => 'ย้ายไปห้อง Server'])
            ->assertHasNoActionErrors();

        $equipment->refresh();
        $this->assertNull($equipment->room_id);
        $this->assertSame($location->id, $equipment->location_id);
        $this->assertDatabaseHas('equipment_movements', [
            'equipment_id' => $equipment->id,
            'from_room_id' => $room->id,
            'to_location_id' => $location->id,
        ]);

        Livewire::actingAs($admin)
            ->test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
            ->callAction('moveEquipment', data: ['place' => 'storage', 'reason' => 'เก็บเข้าคลัง'])
            ->assertHasNoActionErrors();

        $equipment->refresh();
        $this->assertNull($equipment->room_id);
        $this->assertNull($equipment->location_id);
        $this->assertDatabaseHas('equipment_movements', [
            'equipment_id' => $equipment->id,
            'from_location_id' => $location->id,
            'to_room_id' => null,
            'to_location_id' => null,
        ]);
    }

    public function test_table_can_filter_by_location(): void
    {
        $location = Location::factory()->create();
        $inLocation = Equipment::factory()->create(['location_id' => $location->id]);
        $elsewhere = Equipment::factory()->create(['room_id' => Room::factory()->create()->id]);

        Livewire::actingAs($this->makeAdmin())
            ->test(ListEquipment::class)
            ->filterTable('place', "location:{$location->id}")
            ->assertCanSeeTableRecords([$inLocation])
            ->assertCanNotSeeTableRecords([$elsewhere]);
    }

    public function test_admin_can_edit_equipment(): void
    {
        $admin = $this->makeAdmin();
        $equipment = Equipment::factory()->printer()->create(['name' => 'เครื่องพิมพ์เดิม']);

        Livewire::actingAs($admin)
            ->test(EditEquipment::class, ['record' => $equipment->getRouteKey()])
            ->fillForm(['name' => 'เครื่องพิมพ์ใหม่', 'location_note' => 'หลังห้อง'])
            ->call('save')
            ->assertHasNoFormErrors();

        $equipment->refresh();

        $this->assertSame('เครื่องพิมพ์ใหม่', $equipment->name);
        $this->assertSame('หลังห้อง', $equipment->location_note);
    }

    public function test_asset_code_must_be_unique(): void
    {
        $admin = $this->makeAdmin();
        Equipment::factory()->create(['asset_code' => 'DUP-001']);

        Livewire::actingAs($admin)
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'DUP-001',
                'category' => EquipmentCategory::Other->value,
                'name' => 'ซ้ำ',
            ])
            ->call('create')
            ->assertHasFormErrors(['asset_code']);
    }

    public function test_ip_address_must_be_valid(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'NET-0002',
                'category' => EquipmentCategory::Network->value,
                'name' => 'Router',
                'ip_address' => '999.1.1.1',
            ])
            ->call('create')
            ->assertHasFormErrors(['ip_address']);
    }

    public function test_mac_address_must_match_format(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'NET-0003',
                'category' => EquipmentCategory::Network->value,
                'name' => 'Router',
                'mac_address' => 'not-a-mac',
            ])
            ->call('create')
            ->assertHasFormErrors(['mac_address']);
    }

    public function test_mac_address_input_is_masked(): void
    {
        Livewire::actingAs($this->makeAdmin())
            ->test(CreateEquipment::class)
            ->assertFormFieldExists('mac_address', fn (TextInput $field): bool => $field->getMask() === '**:**:**:**:**:**');
    }

    public function test_mac_address_is_saved_in_upper_case(): void
    {
        Livewire::actingAs($this->makeAdmin())
            ->test(CreateEquipment::class)
            ->fillForm([
                'asset_code' => 'NET-0004',
                'category' => EquipmentCategory::Network->value,
                'name' => 'Router',
                'mac_address' => 'aa:bb:cc:dd:ee:0f',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('AA:BB:CC:DD:EE:0F', Equipment::query()->where('asset_code', 'NET-0004')->firstOrFail()->mac_address);
    }

    public function test_table_can_be_filtered_by_category(): void
    {
        $admin = $this->makeAdmin();
        $printer = Equipment::factory()->printer()->create();
        $network = Equipment::factory()->network()->create();

        Livewire::actingAs($admin)
            ->test(ListEquipment::class)
            ->filterTable('category', EquipmentCategory::Printer->value)
            ->assertCanSeeTableRecords([$printer])
            ->assertCanNotSeeTableRecords([$network]);
    }

    public function test_staff_cannot_access_equipment_resource(): void
    {
        $staff = User::factory()->staff()->create(['is_active' => true]);

        $this->actingAs($staff)
            ->get('/admin/equipment')
            ->assertForbidden();
    }
}
