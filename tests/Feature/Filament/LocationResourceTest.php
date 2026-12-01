<?php

namespace Tests\Feature\Filament;

use App\Enums\LocationType;
use App\Filament\Resources\Locations\Pages\CreateLocation;
use App\Filament\Resources\Locations\Pages\EditLocation;
use App\Filament\Resources\Locations\Pages\ListLocations;
use App\Filament\Resources\Locations\RelationManagers\EquipmentRelationManager;
use App\Models\Building;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LocationResourceTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/locations')->assertRedirect('/admin/login');
    }

    public function test_non_admin_cannot_access_locations(): void
    {
        $staff = User::factory()->staff()->create(['is_active' => true]);

        $this->actingAs($staff)->get('/admin/locations')->assertForbidden();
    }

    public function test_admin_can_list_locations_and_see_equipment_count(): void
    {
        $locations = Location::factory()->count(2)->create();
        Equipment::factory()->count(3)->create(['location_id' => $locations->first()->id]);

        Livewire::actingAs($this->makeAdmin())
            ->test(ListLocations::class)
            ->assertCanSeeTableRecords($locations)
            ->assertTableColumnStateSet('equipment_count', 3, $locations->first());
    }

    public function test_admin_can_create_location(): void
    {
        $building = Building::factory()->create();

        Livewire::actingAs($this->makeAdmin())
            ->test(CreateLocation::class)
            ->fillForm([
                'building_id' => $building->id,
                'code' => 'SERVER-1',
                'name' => 'ห้อง Server',
                'type' => LocationType::ServerRoom->value,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $location = Location::query()->where('code', 'SERVER-1')->firstOrFail();

        $this->assertSame(LocationType::ServerRoom, $location->type);
        $this->assertSame($building->id, $location->building_id);
    }

    public function test_location_code_must_be_unique(): void
    {
        Location::factory()->create(['code' => 'DUP-1']);

        Livewire::actingAs($this->makeAdmin())
            ->test(CreateLocation::class)
            ->fillForm([
                'code' => 'DUP-1',
                'name' => 'ซ้ำ',
                'type' => LocationType::Other->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['code']);
    }

    public function test_location_requires_code_name_and_type(): void
    {
        Livewire::actingAs($this->makeAdmin())
            ->test(CreateLocation::class)
            ->fillForm(['code' => '', 'name' => '', 'type' => null])
            ->call('create')
            ->assertHasFormErrors(['code' => 'required', 'name' => 'required', 'type' => 'required']);
    }

    public function test_admin_can_edit_location(): void
    {
        $location = Location::factory()->create(['name' => 'เดิม']);

        Livewire::actingAs($this->makeAdmin())
            ->test(EditLocation::class, ['record' => $location->getRouteKey()])
            ->fillForm(['name' => 'ใหม่', 'type' => LocationType::Office->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $location->refresh();

        $this->assertSame('ใหม่', $location->name);
        $this->assertSame(LocationType::Office, $location->type);
    }

    public function test_location_can_be_soft_deleted_and_equipment_keeps_record(): void
    {
        $location = Location::factory()->create();
        $equipment = Equipment::factory()->create(['location_id' => $location->id]);

        $location->delete();

        $this->assertSoftDeleted($location);
        $this->assertNotNull($equipment->fresh());
    }

    public function test_relation_manager_lists_equipment_and_sets_location_on_create(): void
    {
        $location = Location::factory()->create();
        $inside = Equipment::factory()->create(['location_id' => $location->id]);
        $elsewhere = Equipment::factory()->create(['location_id' => Location::factory()->create()->id]);

        $component = Livewire::actingAs($this->makeAdmin())
            ->test(EquipmentRelationManager::class, [
                'ownerRecord' => $location,
                'pageClass' => EditLocation::class,
            ])
            ->assertCanSeeTableRecords([$inside])
            ->assertCanNotSeeTableRecords([$elsewhere]);

        $component
            ->callAction(TestAction::make('create')->table(), [
                'asset_code' => 'SW-LOC-1',
                'category' => 'network',
                'name' => 'Switch',
                'status' => 'in_service',
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('equipment', [
            'asset_code' => 'SW-LOC-1',
            'location_id' => $location->id,
            'room_id' => null,
        ]);
    }
}
