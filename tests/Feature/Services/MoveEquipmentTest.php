<?php

namespace Tests\Feature\Services;

use App\Models\Equipment;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use App\Services\MoveEquipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoveEquipmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_move_updates_room_and_records_movement(): void
    {
        $admin = User::factory()->admin()->create();
        $from = Room::factory()->create();
        $to = Room::factory()->create();
        $equipment = Equipment::factory()->create(['room_id' => $from->id]);

        $movement = MoveEquipment::move($equipment, $to, 'ย้ายห้อง', $admin);

        $this->assertSame($to->id, $equipment->fresh()->room_id);
        $this->assertSame($from->id, $movement->from_room_id);
        $this->assertSame($to->id, $movement->to_room_id);
        $this->assertSame($admin->id, $movement->moved_by);
        $this->assertSame('ย้ายห้อง', $movement->reason);
    }

    public function test_move_to_null_removes_equipment_from_room(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create();
        $equipment = Equipment::factory()->create(['room_id' => $room->id]);

        $movement = MoveEquipment::move($equipment, null, null, $admin->id);

        $this->assertNull($equipment->fresh()->room_id);
        $this->assertSame($room->id, $movement->from_room_id);
        $this->assertNull($movement->to_room_id);
    }

    public function test_move_from_storage_has_null_origin(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create();
        $equipment = Equipment::factory()->create(['room_id' => null]);

        $movement = MoveEquipment::move($equipment, $room, 'นำเข้าห้อง', $admin);

        $this->assertNull($movement->from_room_id);
        $this->assertCount(1, $equipment->movements);
    }

    public function test_move_room_to_location_to_storage_records_from_and_to(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create();
        $location = Location::factory()->create();
        $equipment = Equipment::factory()->create(['room_id' => $room->id]);

        $toLocation = MoveEquipment::move($equipment, $location, 'ย้ายไปสถานที่', $admin);

        $equipment->refresh();
        $this->assertNull($equipment->room_id);
        $this->assertSame($location->id, $equipment->location_id);
        $this->assertSame($room->id, $toLocation->from_room_id);
        $this->assertNull($toLocation->from_location_id);
        $this->assertNull($toLocation->to_room_id);
        $this->assertSame($location->id, $toLocation->to_location_id);

        $toStorage = MoveEquipment::move($equipment, null, 'เก็บคลัง', $admin);

        $equipment->refresh();
        $this->assertNull($equipment->room_id);
        $this->assertNull($equipment->location_id);
        $this->assertSame($location->id, $toStorage->from_location_id);
        $this->assertNull($toStorage->to_location_id);
        $this->assertNull($toStorage->to_room_id);
        $this->assertSame('คลัง', $toStorage->toPlaceLabel());
        $this->assertSame($location->code, $toStorage->fromPlaceLabel());
    }

    public function test_move_from_location_to_room_clears_location(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create();
        $location = Location::factory()->create();
        $equipment = Equipment::factory()->create(['location_id' => $location->id]);

        $movement = MoveEquipment::move($equipment, $room, 'ย้ายเข้าห้อง', $admin);

        $equipment->refresh();
        $this->assertSame($room->id, $equipment->room_id);
        $this->assertNull($equipment->location_id);
        $this->assertSame($location->id, $movement->from_location_id);
        $this->assertSame($room->id, $movement->to_room_id);
    }
}
