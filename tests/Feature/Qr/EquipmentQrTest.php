<?php

namespace Tests\Feature\Qr;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\UserRole;
use App\Livewire\Qr\ScanEquipmentPage;
use App\Models\Equipment;
use App\Models\EquipmentImage;
use App\Models\Location;
use App\Models\RepairTicket;
use App\Models\Room;
use App\Models\User;
use App\Services\QrCodeGenerator;
use App\Services\QrPrintPlaceholderResolver;
use Database\Seeders\QrPrintTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EquipmentQrTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(): User
    {
        return User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);
    }

    public function test_guest_can_view_public_page_without_management_controls(): void
    {
        $equipment = Equipment::factory()->printer()->create([
            'asset_code' => 'PRN-PUB',
            'name' => 'เครื่องพิมพ์ทดสอบ',
            'serial_number' => 'SN-12345',
            'ip_address' => '10.0.0.15',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
        ]);
        RepairTicket::factory()->create([
            'asset_id' => null,
            'equipment_id' => $equipment->id,
            'symptom' => 'อาการลับภายใน',
        ]);

        $this->get("/e/{$equipment->qr_token}")
            ->assertOk()
            ->assertSee('PRN-PUB')
            ->assertSee('เครื่องพิมพ์ทดสอบ')
            ->assertSee('SN-12345')
            ->assertSee('10.0.0.15')
            ->assertSee('AA:BB:CC:DD:EE:FF')
            ->assertDontSee('สร้างใบงานซ่อม')
            ->assertDontSee('ย้ายตำแหน่ง')
            ->assertDontSee('เปลี่ยนสถานะ')
            ->assertDontSee('อาการลับภายใน')
            ->assertDontSee('ประวัติการซ่อม');
    }

    public function test_unknown_token_returns_404(): void
    {
        $this->get('/e/not-a-real-token')->assertNotFound();
    }

    public function test_regular_user_sees_public_page_without_controls(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $equipment = Equipment::factory()->printer()->create(['asset_code' => 'PRN-USR']);

        $this->actingAs($user)
            ->get("/e/{$equipment->qr_token}")
            ->assertOk()
            ->assertSee('PRN-USR')
            ->assertDontSee('สร้างใบงานซ่อม');
    }

    public function test_staff_sees_management_controls(): void
    {
        $equipment = Equipment::factory()->printer()->create();

        $this->actingAs($this->makeStaff())
            ->get("/e/{$equipment->qr_token}")
            ->assertOk()
            ->assertSee('สร้างใบงานซ่อม')
            ->assertSee('ประวัติการซ่อม');
    }

    public function test_guest_cannot_run_management_actions(): void
    {
        $equipment = Equipment::factory()->printer()->create();

        Livewire::test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->call('updateStatus', AssetStatus::Spare->value)
            ->assertForbidden();

        Livewire::test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->set('symptom', 'x')
            ->call('submitReport')
            ->assertForbidden();

        $this->assertSame(AssetStatus::InService, $equipment->fresh()->status);
        $this->assertDatabaseCount('repair_tickets', 0);
    }

    public function test_regular_user_cannot_run_management_actions(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $equipment = Equipment::factory()->create();

        Livewire::actingAs($user)
            ->test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->call('updateStatus', AssetStatus::Spare->value)
            ->assertForbidden();

        $this->assertSame(AssetStatus::InService, $equipment->fresh()->status);
    }

    public function test_staff_and_admin_can_open_scan_page(): void
    {
        $equipment = Equipment::factory()->printer()->create(['asset_code' => 'PRN-0001']);

        $this->actingAs($this->makeStaff())
            ->get("/e/{$equipment->qr_token}")
            ->assertOk()
            ->assertSee('PRN-0001');

        $this->actingAs(User::factory()->admin()->create(['is_active' => true]))
            ->get("/e/{$equipment->qr_token}")
            ->assertOk();
    }

    public function test_qr_image_route_returns_svg_for_guest(): void
    {
        $equipment = Equipment::factory()->create();

        $this->get("/qr/equipment/{$equipment->qr_token}.svg")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_print_route_requires_staff_or_admin(): void
    {
        $equipment = Equipment::factory()->create();

        $this->get(route('qr.print.equipment', $equipment))->assertRedirect();

        $this->actingAs(User::factory()->create(['role' => UserRole::User, 'is_active' => true]))
            ->get(route('qr.print.equipment', $equipment))
            ->assertForbidden();
    }

    public function test_print_list_without_selection_returns_404(): void
    {
        $this->actingAs($this->makeStaff())
            ->get(route('qr.print.equipment.list'))
            ->assertNotFound();
    }

    public function test_placeholder_resolver_builds_equipment_placeholders(): void
    {
        $equipment = Equipment::factory()->network()->create([
            'asset_code' => 'NET-9',
            'brand' => 'Cisco',
            'model' => 'C2960',
        ]);

        $placeholders = app(QrPrintPlaceholderResolver::class)->resolveEquipment($equipment);

        $this->assertSame('NET-9', $placeholders['asset_code']);
        $this->assertSame('อุปกรณ์เครือข่าย', $placeholders['type']);
        $this->assertSame('Cisco', $placeholders['brand']);
        $this->assertSame(QrCodeGenerator::equipmentUrl($equipment->qr_token), $placeholders['url']);
    }

    public function test_placeholder_resolver_includes_place_label(): void
    {
        $location = Location::factory()->create(['code' => 'SERVER-1']);
        $inLocation = Equipment::factory()->create(['location_id' => $location->id]);
        $inStorage = Equipment::factory()->create();

        $resolver = app(QrPrintPlaceholderResolver::class);

        $this->assertSame('SERVER-1', $resolver->resolveEquipment($inLocation)['place']);
        $this->assertSame('คลัง', $resolver->resolveEquipment($inStorage)['place']);
    }

    public function test_print_list_by_unknown_location_returns_404(): void
    {
        $this->actingAs($this->makeStaff())
            ->get(route('qr.print.equipment.list', ['location' => 999999]))
            ->assertNotFound();
    }

    public function test_print_list_by_location_prints_location_equipment(): void
    {
        $this->seed(QrPrintTemplateSeeder::class);
        $location = Location::factory()->create();
        Equipment::factory()->create(['location_id' => $location->id]);

        $this->actingAs($this->makeStaff())
            ->get(route('qr.print.equipment.list', ['location' => $location->id]))
            ->assertOk();
    }

    public function test_staff_can_report_repair_and_equipment_becomes_damaged(): void
    {
        $staff = $this->makeStaff();
        $equipment = Equipment::factory()->printer()->create();

        Livewire::actingAs($staff)
            ->test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->call('openReportForm')
            ->set('symptom', 'กระดาษติด')
            ->call('submitReport')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('repair_tickets', [
            'equipment_id' => $equipment->id,
            'asset_id' => null,
            'symptom' => 'กระดาษติด',
            'reported_by' => $staff->id,
        ]);
        $this->assertSame(AssetStatus::Damaged, $equipment->fresh()->status);
    }

    public function test_report_requires_symptom(): void
    {
        Livewire::actingAs($this->makeStaff())
            ->test(ScanEquipmentPage::class, ['equipment' => Equipment::factory()->create()])
            ->call('openReportForm')
            ->set('symptom', '')
            ->call('submitReport')
            ->assertHasErrors(['symptom']);
    }

    public function test_duplicate_open_ticket_is_rejected(): void
    {
        $staff = $this->makeStaff();
        $equipment = Equipment::factory()->printer()->create();
        RepairTicket::factory()->create([
            'asset_id' => null,
            'equipment_id' => $equipment->id,
        ]);

        Livewire::actingAs($staff)
            ->test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->set('symptom', 'ซ้ำ')
            ->call('submitReport')
            ->assertSet('errorMessage', 'ครุภัณฑ์ชิ้นนี้มีใบงานซ่อมที่ยังเปิดอยู่แล้ว');

        $this->assertSame(1, RepairTicket::query()->where('equipment_id', $equipment->id)->count());
    }

    public function test_staff_can_change_status(): void
    {
        $equipment = Equipment::factory()->create();

        Livewire::actingAs($this->makeStaff())
            ->test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->call('updateStatus', AssetStatus::Spare->value);

        $this->assertSame(AssetStatus::Spare, $equipment->fresh()->status);
    }

    public function test_staff_can_move_equipment_to_another_room(): void
    {
        $staff = $this->makeStaff();
        $from = Room::factory()->create();
        $to = Room::factory()->create();
        $equipment = Equipment::factory()->create(['room_id' => $from->id]);

        Livewire::actingAs($staff)
            ->test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->set('movePlace', "room:{$to->id}")
            ->set('moveReason', 'ย้ายไปห้องใหม่')
            ->call('submitMove')
            ->assertHasNoErrors();

        $this->assertSame($to->id, $equipment->fresh()->room_id);
        $this->assertDatabaseHas('equipment_movements', [
            'equipment_id' => $equipment->id,
            'from_room_id' => $from->id,
            'to_room_id' => $to->id,
            'moved_by' => $staff->id,
        ]);
    }

    public function test_staff_can_move_equipment_to_location_from_scan_page(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create();
        $location = Location::factory()->serverRoom()->create(['code' => 'SERVER-1']);
        $equipment = Equipment::factory()->create(['room_id' => $room->id]);

        $component = Livewire::actingAs($staff)
            ->test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->set('movePlace', "location:{$location->id}")
            ->set('moveReason', 'ย้ายเข้าห้อง Server')
            ->call('submitMove')
            ->assertHasNoErrors();

        $fresh = $equipment->fresh();
        $this->assertNull($fresh->room_id);
        $this->assertSame($location->id, $fresh->location_id);
        $this->assertDatabaseHas('equipment_movements', [
            'equipment_id' => $equipment->id,
            'from_room_id' => $room->id,
            'to_location_id' => $location->id,
        ]);

        $component->assertSee('SERVER-1');
    }

    public function test_scan_page_shows_equipment_images(): void
    {
        Storage::fake(EquipmentImage::DISK);
        $equipment = Equipment::factory()->create();
        $image = EquipmentImage::factory()->for($equipment)->create();

        Livewire::actingAs($this->makeStaff())
            ->test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->assertSee($image->url());
    }

    public function test_scan_page_hides_image_section_when_no_images(): void
    {
        Livewire::actingAs($this->makeStaff())
            ->test(ScanEquipmentPage::class, ['equipment' => Equipment::factory()->create()])
            ->assertDontSee('รูปภาพ');
    }

    public function test_scan_page_shows_current_location(): void
    {
        $location = Location::factory()->create(['code' => 'OFFICE-9', 'name' => 'สำนักงานทดสอบ']);
        $equipment = Equipment::factory()->create(['location_id' => $location->id]);

        Livewire::actingAs($this->makeStaff())
            ->test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->assertSee('OFFICE-9')
            ->assertSee('สำนักงานทดสอบ');
    }

    public function test_move_requires_reason_and_destination(): void
    {
        Livewire::actingAs($this->makeStaff())
            ->test(ScanEquipmentPage::class, ['equipment' => Equipment::factory()->create()])
            ->call('submitMove')
            ->assertHasErrors(['movePlace', 'moveReason']);
    }

    public function test_staff_can_start_and_complete_ticket_from_scan_page(): void
    {
        $staff = $this->makeStaff();
        $equipment = Equipment::factory()->printer()->damaged()->create();
        $ticket = RepairTicket::factory()->create([
            'asset_id' => null,
            'equipment_id' => $equipment->id,
        ]);

        Livewire::actingAs($staff)
            ->test(ScanEquipmentPage::class, ['equipment' => $equipment])
            ->call('startTicket', $ticket->id)
            ->call('openCompleteForm', $ticket->id)
            ->set('actionsTaken', 'เปลี่ยนตลับหมึก')
            ->set('statusAfter', AssetStatus::InService->value)
            ->call('submitComplete')
            ->assertHasNoErrors();

        $this->assertSame(RepairTicketStatus::Completed, $ticket->fresh()->status);
        $this->assertSame(AssetStatus::InService, $equipment->fresh()->status);
        $this->assertDatabaseHas('repair_histories', [
            'repair_ticket_id' => $ticket->id,
            'equipment_id' => $equipment->id,
            'asset_id' => null,
        ]);
    }
}
