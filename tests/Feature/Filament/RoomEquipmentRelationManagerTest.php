<?php

namespace Tests\Feature\Filament;

use App\Enums\EquipmentCategory;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Filament\Resources\Rooms\RelationManagers\EquipmentRelationManager;
use App\Models\Equipment;
use App\Models\Room;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoomEquipmentRelationManagerTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    public function test_relation_manager_lists_only_equipment_in_room(): void
    {
        $room = Room::factory()->create();
        $inRoom = Equipment::factory()->printer()->create(['room_id' => $room->id]);
        $elsewhere = Equipment::factory()->printer()->create(['room_id' => Room::factory()->create()->id]);

        Livewire::actingAs($this->makeAdmin())
            ->test(EquipmentRelationManager::class, [
                'ownerRecord' => $room,
                'pageClass' => EditRoom::class,
            ])
            ->assertCanSeeTableRecords([$inRoom])
            ->assertCanNotSeeTableRecords([$elsewhere]);
    }

    public function test_can_create_equipment_from_room(): void
    {
        $room = Room::factory()->create();

        Livewire::actingAs($this->makeAdmin())
            ->test(EquipmentRelationManager::class, [
                'ownerRecord' => $room,
                'pageClass' => EditRoom::class,
            ])
            ->callAction(TestAction::make('create')->table(), [
                'asset_code' => 'PRJ-0001',
                'category' => EquipmentCategory::Display->value,
                'name' => 'โปรเจคเตอร์',
                'status' => 'in_service',
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('equipment', [
            'asset_code' => 'PRJ-0001',
            'room_id' => $room->id,
        ]);
    }

    public function test_can_edit_equipment_from_room(): void
    {
        $room = Room::factory()->create();
        $equipment = Equipment::factory()->display()->create(['room_id' => $room->id]);

        Livewire::actingAs($this->makeAdmin())
            ->test(EquipmentRelationManager::class, [
                'ownerRecord' => $room,
                'pageClass' => EditRoom::class,
            ])
            ->callAction(
                TestAction::make('edit')->table($equipment),
                ['name' => 'โปรเจคเตอร์ใหม่'],
            )
            ->assertHasNoFormErrors();

        $this->assertSame('โปรเจคเตอร์ใหม่', $equipment->fresh()->name);
    }
}
