<?php

namespace Tests\Feature\Filament;

use App\Exports\RoomInspectionsExport;
use App\Filament\Resources\RoomInspections\Pages\ListRoomInspections;
use App\Models\Room;
use App\Models\RoomInspection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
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

    public function test_admin_export_follows_table_filters(): void
    {
        $roomA = Room::factory()->create(['name' => 'ห้อง-เอ']);
        $roomB = Room::factory()->create(['name' => 'ห้อง-บี']);
        RoomInspection::factory()->create(['room_id' => $roomA->id]);
        RoomInspection::factory()->create(['room_id' => $roomB->id]);
        Excel::fake();

        Livewire::actingAs(User::factory()->admin()->create(['is_active' => true]))
            ->test(ListRoomInspections::class)
            ->filterTable('room_id', $roomA->id)
            ->callAction('exportExcel');

        Excel::assertDownloaded(
            'room-inspections-'.now()->format('Y-m-d').'.xlsx',
            function (RoomInspectionsExport $export): bool {
                $this->assertSame(['ห้อง-เอ'], $export->collectionRows()->pluck(2)->all());

                return true;
            },
        );
    }

    public function test_staff_cannot_see_export_action(): void
    {
        Livewire::actingAs(User::factory()->staff()->create(['is_active' => true]))
            ->test(ListRoomInspections::class)
            ->assertActionHidden('exportExcel');
    }

    public function test_admin_can_export_pdf_following_filters(): void
    {
        $roomA = Room::factory()->create(['name' => 'ห้อง-เอ']);
        $roomB = Room::factory()->create(['name' => 'ห้อง-บี']);
        RoomInspection::factory()->create(['room_id' => $roomA->id]);
        RoomInspection::factory()->create(['room_id' => $roomB->id]);

        Livewire::actingAs(User::factory()->admin()->create(['is_active' => true]))
            ->test(ListRoomInspections::class)
            ->filterTable('room_id', $roomA->id)
            ->callAction('exportPdf')
            ->assertFileDownloaded('room-inspections-'.now()->format('Y-m-d').'.pdf');
    }

    public function test_staff_cannot_see_pdf_export_action(): void
    {
        Livewire::actingAs(User::factory()->staff()->create(['is_active' => true]))
            ->test(ListRoomInspections::class)
            ->assertActionHidden('exportPdf');
    }
}
