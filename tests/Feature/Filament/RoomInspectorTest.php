<?php

namespace Tests\Feature\Filament;

use App\Enums\UserRole;
use App\Filament\Resources\Rooms\Pages\CreateRoom;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Filament\Resources\Rooms\Pages\ListRooms;
use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoomInspectorTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    private function makeStaff(string $name = 'ผู้รับผิดชอบทดสอบ'): User
    {
        return User::factory()->staff()->create(['name' => $name, 'is_active' => true]);
    }

    public function test_admin_can_assign_inspector_when_creating_room(): void
    {
        $admin = $this->makeAdmin();
        $staff = $this->makeStaff();
        $building = Building::factory()->create();

        Livewire::actingAs($admin)
            ->test(CreateRoom::class)
            ->fillForm([
                'building_id' => $building->id,
                'code' => 'RM-101',
                'name' => 'ห้อง 101',
                'student_desk_count' => 2,
                'inspector_id' => $staff->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('rooms', [
            'code' => 'RM-101',
            'inspector_id' => $staff->id,
        ]);
    }

    public function test_admin_can_change_and_clear_room_inspector(): void
    {
        $admin = $this->makeAdmin();
        $first = $this->makeStaff('ผู้รับผิดชอบคนแรก');
        $second = $this->makeStaff('ผู้รับผิดชอบคนที่สอง');
        $room = Room::factory()->create(['inspector_id' => $first->id]);

        Livewire::actingAs($admin)
            ->test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->fillForm(['inspector_id' => $second->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($second->id, $room->fresh()->inspector_id);

        Livewire::actingAs($admin)
            ->test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->fillForm(['inspector_id' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($room->fresh()->inspector_id);
    }

    public function test_room_inspector_must_be_admin_or_staff(): void
    {
        $admin = $this->makeAdmin();
        $regularUser = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(CreateRoom::class)
            ->fillForm([
                'building_id' => Building::factory()->create()->id,
                'code' => 'RM-102',
                'name' => 'ห้อง 102',
                'student_desk_count' => 0,
                'inspector_id' => $regularUser->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['inspector_id']);

        $this->assertDatabaseMissing('rooms', ['code' => 'RM-102']);
    }

    public function test_inactive_staff_cannot_be_newly_assigned(): void
    {
        $admin = $this->makeAdmin();
        $inactiveStaff = User::factory()->staff()->create(['is_active' => false]);

        Livewire::actingAs($admin)
            ->test(CreateRoom::class)
            ->fillForm([
                'building_id' => Building::factory()->create()->id,
                'code' => 'RM-103',
                'name' => 'ห้อง 103',
                'student_desk_count' => 0,
                'inspector_id' => $inactiveStaff->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['inspector_id']);

        $this->assertDatabaseMissing('rooms', ['code' => 'RM-103']);
    }

    public function test_existing_inactive_inspector_keeps_its_assignment_on_save(): void
    {
        $admin = $this->makeAdmin();
        $inactiveStaff = User::factory()->staff()->create([
            'name' => 'ผู้รับผิดชอบถูกระงับ',
            'is_active' => false,
        ]);
        $room = Room::factory()->create(['inspector_id' => $inactiveStaff->id]);

        Livewire::actingAs($admin)
            ->test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->assertFormFieldExists('inspector_id')
            ->fillForm(['name' => 'ชื่อห้องที่แก้ไข'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('ชื่อห้องที่แก้ไข', $room->fresh()->name);
        $this->assertSame($inactiveStaff->id, $room->fresh()->inspector_id);
    }

    public function test_admin_can_bulk_assign_room_inspector(): void
    {
        $admin = $this->makeAdmin();
        $staff = $this->makeStaff();
        $first = Room::factory()->create();
        $second = Room::factory()->create();

        Livewire::actingAs($admin)
            ->test(ListRooms::class)
            ->callTableBulkAction('assignInspector', [$first->getKey(), $second->getKey()], [
                'inspector_id' => $staff->id,
            ])
            ->assertHasNoActionErrors();

        $this->assertSame($staff->id, $first->fresh()->inspector_id);
        $this->assertSame($staff->id, $second->fresh()->inspector_id);
    }

    public function test_rooms_table_shows_and_filters_assigned_inspector(): void
    {
        $admin = $this->makeAdmin();
        $staff = $this->makeStaff('ผู้รับผิดชอบกรอง');
        $assigned = Room::factory()->create(['name' => 'ห้องที่มอบหมาย', 'inspector_id' => $staff->id]);
        $unassigned = Room::factory()->create(['name' => 'ห้องที่ยังไม่มอบหมาย']);

        Livewire::actingAs($admin)
            ->test(ListRooms::class)
            ->assertSee('ผู้รับผิดชอบตรวจห้อง')
            ->assertSee($staff->name)
            ->filterTable('inspector_id', $staff->id)
            ->assertCanSeeTableRecords([$assigned])
            ->assertCanNotSeeTableRecords([$unassigned]);
    }

    public function test_deleting_inspector_clears_room_assignment(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create(['inspector_id' => $staff->id]);

        $staff->delete();

        $this->assertNull($room->fresh()->inspector_id);
    }
}
