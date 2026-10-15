<?php

namespace Tests\Feature\Filament;

use App\Enums\AssetStatus;
use App\Enums\UserRole;
use App\Exports\RoomAssetsExport;
use App\Exports\RoomDesksExport;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Filament\Resources\Rooms\Pages\ListRooms;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Desk;
use App\Models\Room;
use App\Models\User;
use App\Services\QrCodeGenerator;
use App\Support\RoomListQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoomExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    private function makeStaff(): User
    {
        return User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);
    }

    public function test_admin_can_download_desks_excel(): void
    {
        $admin = $this->makeAdmin();
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $desk = Desk::factory()->withAssetCode('DESK-001')->create(['room_id' => $room->id, 'desk_number' => 1]);

        $response = $this->actingAs($admin)
            ->get(route('admin.rooms.export-excel', ['type' => 'desks']));

        $response->assertOk();
        $response->assertDownload('desks-'.now()->format('Y-m-d').'.xlsx');

        $rows = (new RoomDesksExport([$room->id]))->collectionRows();
        $this->assertCount(1, $rows);
        $this->assertSame($desk->displayLabel(), $rows->first()[4]);
        $this->assertSame('DESK-001', $rows->first()[5]);
        $this->assertSame(QrCodeGenerator::deskUrl($desk->qr_token), $rows->last()[12]);
    }

    public function test_building_filter_scopes_desk_export(): void
    {
        $admin = $this->makeAdmin();
        $buildingA = Building::factory()->create();
        $buildingB = Building::factory()->create();
        $roomA = Room::factory()->create(['building_id' => $buildingA->id]);
        $roomB = Room::factory()->create(['building_id' => $buildingB->id]);
        Desk::factory()->create(['room_id' => $roomA->id, 'desk_number' => 1]);
        Desk::factory()->create(['room_id' => $roomB->id, 'desk_number' => 1]);

        $roomIds = RoomListQuery::roomIds(['building_id' => $buildingA->id]);

        $this->assertSame([$roomA->id], $roomIds);

        $rows = (new RoomDesksExport($roomIds))->collectionRows();
        $this->assertCount(1, $rows);
        $this->assertSame($roomA->code, $rows->first()[1]);

        $this->actingAs($admin)
            ->get(route('admin.rooms.export-excel', [
                'type' => 'desks',
                'building_id' => $buildingA->id,
            ]))
            ->assertOk()
            ->assertDownload();
    }

    public function test_admin_can_download_assets_excel_including_unassigned(): void
    {
        $admin = $this->makeAdmin();
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);

        $case = Asset::factory()->caseUnit()->create(['status' => AssetStatus::InService->value]);
        $monitor = Asset::factory()->monitor()->create(['status' => AssetStatus::InService->value]);
        $unassigned = Asset::factory()->caseUnit()->create(['asset_code' => 'UNASSIGNED-1']);

        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 1,
            'case_asset_id' => $case->id,
            'monitor_asset_id' => $monitor->id,
        ]);

        $otherBuilding = Building::factory()->create();
        $otherRoom = Room::factory()->create(['building_id' => $otherBuilding->id]);
        $otherCase = Asset::factory()->caseUnit()->create(['asset_code' => 'OTHER-CASE']);
        Desk::factory()->create([
            'room_id' => $otherRoom->id,
            'desk_number' => 1,
            'case_asset_id' => $otherCase->id,
        ]);

        $roomIds = RoomListQuery::roomIds(['building_id' => $building->id]);
        $rows = (new RoomAssetsExport($roomIds))->collectionRows();
        $codes = $rows->map(fn (array $row): string => (string) $row[0])->all();

        $this->assertContains($case->asset_code, $codes);
        $this->assertContains($monitor->asset_code, $codes);
        $this->assertContains($unassigned->asset_code, $codes);
        $this->assertNotContains($otherCase->asset_code, $codes);

        $unassignedRow = $rows->first(fn (array $row): bool => $row[0] === $unassigned->asset_code);
        $this->assertSame('ยังไม่ผูกโต๊ะ', $unassignedRow[10]);
        $this->assertSame(QrCodeGenerator::assetUrl($unassigned->qr_token), $unassignedRow[13]);

        $this->actingAs($admin)
            ->get(route('admin.rooms.export-excel', [
                'type' => 'assets',
                'building_id' => $building->id,
            ]))
            ->assertOk()
            ->assertDownload('assets-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_staff_cannot_export_excel(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff)
            ->get(route('admin.rooms.export-excel', ['type' => 'desks']))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_export(): void
    {
        $this->get(route('admin.rooms.export-excel', ['type' => 'desks']))
            ->assertRedirect();
    }

    public function test_admin_sees_export_action_on_rooms_list(): void
    {
        $admin = $this->makeAdmin();

        Livewire::actingAs($admin)
            ->test(ListRooms::class)
            ->assertActionVisible('exportExcel');
    }

    public function test_staff_does_not_see_export_action_on_rooms_list(): void
    {
        $staff = $this->makeStaff();

        Livewire::actingAs($staff)
            ->test(ListRooms::class)
            ->assertActionHidden('exportExcel');
    }

    public function test_admin_can_download_desks_excel_for_single_room(): void
    {
        $admin = $this->makeAdmin();
        $roomA = Room::factory()->create(['code' => 'R-A']);
        $roomB = Room::factory()->create(['code' => 'R-B']);
        $deskA = Desk::factory()->create(['room_id' => $roomA->id, 'desk_number' => 1]);
        Desk::factory()->create(['room_id' => $roomB->id, 'desk_number' => 1]);

        $response = $this->actingAs($admin)
            ->get(route('admin.rooms.export-excel', [
                'type' => 'desks',
                'room_id' => $roomA->id,
            ]));

        $response->assertOk();
        $response->assertDownload('desks-R-A-'.now()->format('Y-m-d').'.xlsx');

        $rows = (new RoomDesksExport([$roomA->id]))->collectionRows();
        $this->assertCount(1, $rows);
        $this->assertSame($deskA->displayLabel(), $rows->first()[4]);
    }

    public function test_admin_can_download_assets_excel_for_single_room_excluding_unassigned(): void
    {
        $admin = $this->makeAdmin();
        $roomA = Room::factory()->create(['code' => 'LAB1']);
        $roomB = Room::factory()->create(['code' => 'LAB2']);

        $case = Asset::factory()->caseUnit()->create(['status' => AssetStatus::InService->value]);
        $monitor = Asset::factory()->monitor()->create(['status' => AssetStatus::InService->value]);
        $unassigned = Asset::factory()->caseUnit()->create(['asset_code' => 'UNASSIGNED-ROOM']);
        $otherCase = Asset::factory()->caseUnit()->create(['asset_code' => 'OTHER-ROOM-CASE']);

        Desk::factory()->create([
            'room_id' => $roomA->id,
            'desk_number' => 1,
            'case_asset_id' => $case->id,
            'monitor_asset_id' => $monitor->id,
        ]);
        Desk::factory()->create([
            'room_id' => $roomB->id,
            'desk_number' => 1,
            'case_asset_id' => $otherCase->id,
        ]);

        $rows = (new RoomAssetsExport([$roomA->id], includeUnassigned: false))->collectionRows();
        $codes = $rows->map(fn (array $row): string => (string) $row[0])->all();

        $this->assertContains($case->asset_code, $codes);
        $this->assertContains($monitor->asset_code, $codes);
        $this->assertNotContains($unassigned->asset_code, $codes);
        $this->assertNotContains($otherCase->asset_code, $codes);

        $this->actingAs($admin)
            ->get(route('admin.rooms.export-excel', [
                'type' => 'assets',
                'room_id' => $roomA->id,
            ]))
            ->assertOk()
            ->assertDownload('assets-LAB1-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_admin_sees_export_action_on_edit_room(): void
    {
        $admin = $this->makeAdmin();
        $room = Room::factory()->create();

        Livewire::actingAs($admin)
            ->test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->assertActionVisible('exportExcel');
    }

    public function test_staff_does_not_see_export_action_on_edit_room(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create();

        Livewire::actingAs($staff)
            ->test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->assertActionHidden('exportExcel');
    }
}
