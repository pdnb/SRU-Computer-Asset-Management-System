<?php

namespace Tests\Unit\Support;

use App\Models\Building;
use App\Models\Location;
use App\Models\Room;
use App\Support\EquipmentPlaceOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentPlaceOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_options_group_rooms_and_locations_by_building_and_include_storage(): void
    {
        $building = Building::factory()->create(['code' => 'B1', 'name' => 'อาคาร 1']);
        $room = Room::factory()->create(['building_id' => $building->id, 'code' => 'COM2', 'name' => 'คอมพิวเตอร์ 2']);
        $location = Location::factory()->serverRoom()->create([
            'building_id' => $building->id,
            'code' => 'SERVER-1',
            'name' => 'ห้อง Server',
        ]);
        $orphan = Location::factory()->create(['building_id' => null, 'code' => 'LOBBY']);

        $options = EquipmentPlaceOptions::options();

        $this->assertSame(
            [EquipmentPlaceOptions::STORAGE => EquipmentPlaceOptions::STORAGE_LABEL],
            $options[EquipmentPlaceOptions::STORAGE_LABEL],
        );
        $this->assertSame('COM2 — คอมพิวเตอร์ 2', $options['B1 — อาคาร 1']["room:{$room->id}"]);
        $this->assertSame(
            'SERVER-1 — ห้อง Server (ห้อง Server/ห้องเครือข่าย)',
            $options['B1 — อาคาร 1']["location:{$location->id}"],
        );
        $this->assertArrayHasKey("location:{$orphan->id}", $options[EquipmentPlaceOptions::NO_BUILDING_GROUP]);
    }

    public function test_options_exclude_inactive_places(): void
    {
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id, 'is_active' => false]);
        $location = Location::factory()->create(['building_id' => $building->id, 'is_active' => false]);

        $flat = EquipmentPlaceOptions::flatOptions();

        $this->assertArrayNotHasKey("room:{$room->id}", $flat);
        $this->assertArrayNotHasKey("location:{$location->id}", $flat);
        $this->assertArrayHasKey('storage', $flat);
    }

    public function test_resolve_maps_keys_to_room_and_location_ids(): void
    {
        $this->assertSame(['room_id' => 5, 'location_id' => null], EquipmentPlaceOptions::resolve('room:5'));
        $this->assertSame(['room_id' => null, 'location_id' => 7], EquipmentPlaceOptions::resolve('location:7'));
        $this->assertSame(['room_id' => null, 'location_id' => null], EquipmentPlaceOptions::resolve('storage'));
        $this->assertSame(['room_id' => null, 'location_id' => null], EquipmentPlaceOptions::resolve(null));
        $this->assertSame(['room_id' => null, 'location_id' => null], EquipmentPlaceOptions::resolve('room:abc'));
        $this->assertSame(['room_id' => null, 'location_id' => null], EquipmentPlaceOptions::resolve('desk:3'));
        $this->assertSame(['room_id' => null, 'location_id' => null], EquipmentPlaceOptions::resolve('room:0'));
    }

    public function test_find_returns_matching_model_or_null(): void
    {
        $room = Room::factory()->create();
        $location = Location::factory()->create();

        $this->assertTrue(EquipmentPlaceOptions::find("room:{$room->id}")->is($room));
        $this->assertTrue(EquipmentPlaceOptions::find("location:{$location->id}")->is($location));
        $this->assertNull(EquipmentPlaceOptions::find('storage'));
        $this->assertNull(EquipmentPlaceOptions::find('room:99999'));
    }

    public function test_key_for_and_apply_to_form_data(): void
    {
        $this->assertSame('room:3', EquipmentPlaceOptions::keyFor(3, null));
        $this->assertSame('location:4', EquipmentPlaceOptions::keyFor(null, 4));
        $this->assertSame('storage', EquipmentPlaceOptions::keyFor(null, null));

        $this->assertSame(
            ['name' => 'x', 'room_id' => null, 'location_id' => 4],
            EquipmentPlaceOptions::applyToFormData(['name' => 'x', 'place' => 'location:4']),
        );
        $this->assertSame(['name' => 'x'], EquipmentPlaceOptions::applyToFormData(['name' => 'x']));
    }
}
