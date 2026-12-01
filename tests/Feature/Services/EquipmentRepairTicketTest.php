<?php

namespace Tests\Feature\Services;

use App\Enums\AssetStatus;
use App\Enums\EquipmentCategory;
use App\Enums\RepairTicketSource;
use App\Enums\RepairTicketStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Equipment;
use App\Models\RepairTicket;
use App\Models\User;
use App\Services\CompleteRepairTicket;
use App\Services\CreateRepairTicket;
use App\Services\StartRepairTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentRepairTicketTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(): User
    {
        return User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);
    }

    public function test_create_ticket_for_equipment_uses_equipment_fk_and_marks_damaged(): void
    {
        $equipment = Equipment::factory()->printer()->create();

        $ticket = CreateRepairTicket::create(
            asset: $equipment,
            symptom: 'พิมพ์ไม่ออก',
            source: RepairTicketSource::Staff,
            reportedBy: $this->makeStaff()->id,
        );

        $this->assertNotNull($ticket);
        $this->assertNull($ticket->asset_id);
        $this->assertSame($equipment->id, $ticket->equipment_id);
        $this->assertSame(AssetStatus::Damaged, $equipment->fresh()->status);
        $this->assertSame($equipment->asset_code, $ticket->subject_code);
        $this->assertSame(EquipmentCategory::Printer->label(), $ticket->subject_label);
    }

    public function test_duplicate_open_ticket_for_equipment_returns_null(): void
    {
        $equipment = Equipment::factory()->create();

        $first = CreateRepairTicket::create($equipment, 'เสีย', RepairTicketSource::Admin);
        $second = CreateRepairTicket::create($equipment, 'เสียอีก', RepairTicketSource::Admin);

        $this->assertNotNull($first);
        $this->assertNull($second);
    }

    public function test_equipment_not_in_service_keeps_status_when_ticket_created(): void
    {
        $equipment = Equipment::factory()->create(['status' => AssetStatus::Spare->value]);

        CreateRepairTicket::create($equipment, 'เสีย', RepairTicketSource::Admin);

        $this->assertSame(AssetStatus::Spare, $equipment->fresh()->status);
    }

    public function test_create_ticket_for_asset_still_works(): void
    {
        $asset = Asset::factory()->caseUnit()->create();

        $ticket = CreateRepairTicket::create($asset, 'เปิดไม่ติด', RepairTicketSource::Staff);

        $this->assertSame($asset->id, $ticket->asset_id);
        $this->assertNull($ticket->equipment_id);
        $this->assertSame($asset->asset_code, $ticket->subject_code);
        $this->assertSame('เคส', $ticket->subject_label);
    }

    public function test_start_ticket_sets_equipment_repairing(): void
    {
        $equipment = Equipment::factory()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => null, 'equipment_id' => $equipment->id]);

        StartRepairTicket::start($ticket);

        $this->assertSame(RepairTicketStatus::InProgress, $ticket->fresh()->status);
        $this->assertSame(AssetStatus::Repairing, $equipment->fresh()->status);
    }

    public function test_complete_ticket_for_equipment_records_history_and_status(): void
    {
        $staff = $this->makeStaff();
        $equipment = Equipment::factory()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => null, 'equipment_id' => $equipment->id]);

        $history = CompleteRepairTicket::complete(
            ticket: $ticket,
            actionsTaken: 'เปลี่ยนสายแลน',
            partsUsed: 'สาย CAT6',
            cost: 120.0,
            statusAfter: AssetStatus::InService,
            repairedBy: $staff->id,
        );

        $this->assertNull($history->asset_id);
        $this->assertSame($equipment->id, $history->equipment_id);
        $this->assertSame(RepairTicketStatus::Completed, $ticket->fresh()->status);
        $this->assertSame(AssetStatus::InService, $equipment->fresh()->status);
        $this->assertCount(1, $equipment->repairHistories);
    }

    public function test_complete_with_disposed_status_stamps_disposed_at(): void
    {
        $equipment = Equipment::factory()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => null, 'equipment_id' => $equipment->id]);

        CompleteRepairTicket::complete($ticket, 'ซ่อมไม่ได้', null, null, AssetStatus::Disposed, $this->makeStaff()->id);

        $this->assertNotNull($equipment->fresh()->disposed_at);
    }
}
