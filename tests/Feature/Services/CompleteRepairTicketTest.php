<?php

namespace Tests\Feature\Services;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\RepairTicket;
use App\Models\User;
use App\Services\CompleteRepairTicket;
use App\Services\StartRepairTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompleteRepairTicketTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(): User
    {
        return User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);
    }

    public function test_complete_ticket_creates_repair_history(): void
    {
        $staff  = $this->makeStaff();
        $asset  = Asset::factory()->caseUnit()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => $asset->id, 'status' => 'reported']);

        CompleteRepairTicket::complete(
            ticket: $ticket,
            actionsTaken: 'เปลี่ยนพอร์ต USB',
            partsUsed: 'USB hub',
            cost: 150.0,
            statusAfter: AssetStatus::InService,
            repairedBy: $staff->id,
        );

        $this->assertDatabaseHas('repair_histories', [
            'repair_ticket_id' => $ticket->id,
            'asset_id'         => $asset->id,
            'actions_taken'    => 'เปลี่ยนพอร์ต USB',
            'parts_used'       => 'USB hub',
            'repaired_by'      => $staff->id,
        ]);
    }

    public function test_complete_ticket_closes_ticket_and_updates_asset_status(): void
    {
        $staff  = $this->makeStaff();
        $asset  = Asset::factory()->caseUnit()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => $asset->id, 'status' => 'reported']);

        CompleteRepairTicket::complete(
            ticket: $ticket,
            actionsTaken: 'ทดสอบ',
            partsUsed: null,
            cost: null,
            statusAfter: AssetStatus::InService,
            repairedBy: $staff->id,
        );

        $this->assertEquals(RepairTicketStatus::Completed, $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->completed_at);
        $this->assertEquals(AssetStatus::InService, $asset->fresh()->status);
    }

    public function test_start_ticket_transitions_to_in_progress(): void
    {
        $staff  = $this->makeStaff();
        $asset  = Asset::factory()->caseUnit()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => $asset->id, 'status' => 'reported']);

        StartRepairTicket::start($ticket);

        $this->assertEquals(RepairTicketStatus::InProgress, $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->started_at);
        $this->assertEquals(AssetStatus::Repairing, $asset->fresh()->status);
    }

    public function test_complete_ticket_with_disposed_status(): void
    {
        $staff  = $this->makeStaff();
        $asset  = Asset::factory()->caseUnit()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => $asset->id, 'status' => 'reported']);

        CompleteRepairTicket::complete(
            ticket: $ticket,
            actionsTaken: 'เกินซ่อม ส่งจำหน่าย',
            partsUsed: null,
            cost: null,
            statusAfter: AssetStatus::Disposed,
            repairedBy: $staff->id,
        );

        $freshAsset = $asset->fresh();
        $this->assertEquals(AssetStatus::Disposed, $freshAsset->status);
        $this->assertNotNull($freshAsset->disposed_at);
    }
}
