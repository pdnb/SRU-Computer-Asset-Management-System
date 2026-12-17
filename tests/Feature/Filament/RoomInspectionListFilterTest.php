<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\RoomInspections\Pages\ListRoomInspections;
use App\Models\Room;
use App\Models\RoomInspection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoomInspectionListFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_can_be_filtered_by_room(): void
    {
        $roomA = Room::factory()->create();
        $roomB = Room::factory()->create();
        $inA = RoomInspection::factory()->create(['room_id' => $roomA->id]);
        $inB = RoomInspection::factory()->create(['room_id' => $roomB->id]);

        Livewire::actingAs(User::factory()->admin()->create(['is_active' => true]))
            ->test(ListRoomInspections::class)
            ->filterTable('room_id', $roomA->id)
            ->assertCanSeeTableRecords([$inA])
            ->assertCanNotSeeTableRecords([$inB]);
    }

    public function test_list_can_be_filtered_by_inspector(): void
    {
        $inspectorA = User::factory()->create(['is_active' => true]);
        $inspectorB = User::factory()->create(['is_active' => true]);
        $inA = RoomInspection::factory()->create(['inspector_id' => $inspectorA->id]);
        $inB = RoomInspection::factory()->create(['inspector_id' => $inspectorB->id]);

        Livewire::actingAs(User::factory()->admin()->create(['is_active' => true]))
            ->test(ListRoomInspections::class)
            ->filterTable('inspector_id', $inspectorA->id)
            ->assertCanSeeTableRecords([$inA])
            ->assertCanNotSeeTableRecords([$inB]);
    }
}
