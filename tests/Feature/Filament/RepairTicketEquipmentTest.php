<?php

namespace Tests\Feature\Filament;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Filament\Resources\RepairTickets\Pages\ListRepairTickets;
use App\Models\Asset;
use App\Models\Equipment;
use App\Models\RepairTicket;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RepairTicketEquipmentTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    public function test_list_shows_both_asset_and_equipment_tickets(): void
    {
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'CASE-T1']);
        $equipment = Equipment::factory()->printer()->create(['asset_code' => 'PRN-T1']);
        $assetTicket = RepairTicket::factory()->create(['asset_id' => $asset->id]);
        $equipmentTicket = RepairTicket::factory()->create(['asset_id' => null, 'equipment_id' => $equipment->id]);

        Livewire::actingAs($this->makeAdmin())
            ->test(ListRepairTickets::class)
            ->assertCanSeeTableRecords([$assetTicket, $equipmentTicket])
            ->assertSee('CASE-T1')
            ->assertSee('PRN-T1');
    }

    public function test_table_search_matches_equipment_code(): void
    {
        $equipment = Equipment::factory()->printer()->create(['asset_code' => 'PRN-SEARCH']);
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'CASE-OTHER']);
        $equipmentTicket = RepairTicket::factory()->create(['asset_id' => null, 'equipment_id' => $equipment->id]);
        $assetTicket = RepairTicket::factory()->create(['asset_id' => $asset->id]);

        Livewire::actingAs($this->makeAdmin())
            ->test(ListRepairTickets::class)
            ->searchTable('PRN-SEARCH')
            ->assertCanSeeTableRecords([$equipmentTicket])
            ->assertCanNotSeeTableRecords([$assetTicket]);
    }

    public function test_admin_can_start_and_complete_equipment_ticket_from_table(): void
    {
        $equipment = Equipment::factory()->printer()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => null, 'equipment_id' => $equipment->id]);

        Livewire::actingAs($this->makeAdmin())
            ->test(ListRepairTickets::class)
            ->callAction(TestAction::make('startRepair')->table($ticket))
            ->callAction(TestAction::make('completeRepair')->table($ticket), [
                'actions_taken' => 'เปลี่ยนชุดดรัม',
                'status_after' => AssetStatus::InService->value,
            ])
            ->assertHasNoFormErrors();

        $this->assertSame(RepairTicketStatus::Completed, $ticket->fresh()->status);
        $this->assertSame(AssetStatus::InService, $equipment->fresh()->status);
    }
}
