<?php

namespace Tests\Feature\Filament;

use App\Exports\RoomAssetsWorkbookExport;
use App\Exports\RoomEquipmentExport;
use App\Models\Building;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use App\Services\QrCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomEquipmentExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_equipment_export_contains_room_equipment_row(): void
    {
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $equipment = Equipment::factory()->network()->create([
            'asset_code' => 'NET-EXP-1',
            'room_id' => $room->id,
            'ip_address' => '10.0.0.5',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'location_note' => 'ตู้ Rack',
        ]);
        $other = Equipment::factory()->create([
            'asset_code' => 'OTHER-EXP',
            'room_id' => Room::factory()->create()->id,
        ]);

        $rows = (new RoomEquipmentExport([$room->id], includeUnassigned: false))->collectionRows();

        $this->assertCount(1, $rows);
        $this->assertSame('NET-EXP-1', $rows->first()[0]);
        $this->assertSame('อุปกรณ์เครือข่าย', $rows->first()[1]);
        $this->assertSame($room->code, $rows->first()[7]);
        $this->assertSame('ตู้ Rack', $rows->first()[9]);
        $this->assertSame('10.0.0.5', $rows->first()[10]);
        $this->assertSame('AA:BB:CC:DD:EE:FF', $rows->first()[11]);
        $this->assertSame(QrCodeGenerator::equipmentUrl($equipment->qr_token), $rows->first()[13]);
        $this->assertSame('MAC Address', (new RoomEquipmentExport([]))->headings()[11]);
        $this->assertNotContains($other->asset_code, $rows->pluck(0)->all());
    }

    public function test_equipment_export_includes_unassigned_when_requested(): void
    {
        $room = Room::factory()->create();
        Equipment::factory()->create(['asset_code' => 'IN-ROOM', 'room_id' => $room->id]);
        Equipment::factory()->create(['asset_code' => 'NO-ROOM', 'room_id' => null]);

        $codes = (new RoomEquipmentExport([$room->id]))->collectionRows()->pluck(0)->all();

        $this->assertContains('IN-ROOM', $codes);
        $this->assertContains('NO-ROOM', $codes);
    }

    public function test_equipment_export_includes_equipment_in_locations_when_exporting_all(): void
    {
        $building = Building::factory()->create();
        $location = Location::factory()->serverRoom()->create([
            'building_id' => $building->id,
            'code' => 'SERVER-1',
        ]);
        Equipment::factory()->network()->create([
            'asset_code' => 'IN-LOC',
            'location_id' => $location->id,
        ]);

        $rows = (new RoomEquipmentExport([]))->collectionRows();

        $this->assertSame(['IN-LOC'], $rows->pluck(0)->all());
        $this->assertSame($building->name, $rows->first()[6]);
        $this->assertSame('SERVER-1', $rows->first()[7]);
        $this->assertSame('ห้อง Server', $rows->first()[8]);
    }

    public function test_equipment_export_for_specific_room_excludes_location_equipment(): void
    {
        $room = Room::factory()->create();
        Equipment::factory()->create(['asset_code' => 'IN-ROOM', 'room_id' => $room->id]);
        Equipment::factory()->create(['asset_code' => 'IN-LOC', 'location_id' => Location::factory()->create()->id]);

        $codes = (new RoomEquipmentExport([$room->id], includeUnassigned: false))->collectionRows()->pluck(0)->all();

        $this->assertSame(['IN-ROOM'], $codes);
    }

    public function test_equipment_export_with_no_rooms_and_no_unassigned_is_empty(): void
    {
        Equipment::factory()->create(['room_id' => null]);

        $this->assertCount(0, (new RoomEquipmentExport([], includeUnassigned: false))->collectionRows());
    }

    public function test_workbook_has_assets_and_equipment_sheets(): void
    {
        $sheets = (new RoomAssetsWorkbookExport([]))->sheets();

        $this->assertCount(2, $sheets);
        $this->assertSame('ครุภัณฑ์คอมพิวเตอร์', $sheets[0]->title());
        $this->assertSame('ครุภัณฑ์อื่นๆ', $sheets[1]->title());
    }

    public function test_admin_can_download_assets_excel_with_equipment_sheet(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);
        $room = Room::factory()->create();
        Equipment::factory()->create(['room_id' => $room->id]);

        $this->actingAs($admin)
            ->get(route('admin.rooms.export-excel', ['type' => 'assets', 'room_id' => $room->id]))
            ->assertOk()
            ->assertDownload();
    }
}
