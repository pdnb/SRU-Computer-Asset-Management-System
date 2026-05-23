<?php

namespace Tests\Feature\Qr;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\RepairTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AssetQrTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(): User
    {
        return User::factory()->create([
            'role'      => UserRole::Staff,
            'is_active' => true,
        ]);
    }

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'role'      => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    private function makeRegularUser(): User
    {
        return User::factory()->create([
            'role'      => UserRole::User,
            'is_active' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $asset = Asset::factory()->caseUnit()->create();

        $this->get("/a/{$asset->qr_token}")
            ->assertRedirectToRoute('qr.login');
    }

    public function test_regular_user_gets_403(): void
    {
        $user = $this->makeRegularUser();
        $asset = Asset::factory()->caseUnit()->create();

        $this->actingAs($user)
            ->get("/a/{$asset->qr_token}")
            ->assertForbidden();
    }

    public function test_staff_can_access_asset_page(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();

        $this->actingAs($staff)
            ->get("/a/{$asset->qr_token}")
            ->assertOk();
    }

    public function test_admin_can_access_asset_page(): void
    {
        $admin = $this->makeAdmin();
        $asset = Asset::factory()->monitor()->create();

        $this->actingAs($admin)
            ->get("/a/{$asset->qr_token}")
            ->assertOk();
    }

    public function test_asset_qr_page_returns_404_for_unknown_token(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff)
            ->get('/a/' . Str::uuid())
            ->assertNotFound();
    }

    public function test_staff_can_create_repair_ticket_from_asset_page(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();

        Livewire::actingAs($staff)
            ->test(\App\Livewire\Qr\ScanAssetPage::class, ['asset' => $asset])
            ->call('openReportForm')
            ->set('symptom', 'พอร์ต USB เสีย')
            ->call('submitReport')
            ->assertSet('showReportForm', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('repair_tickets', [
            'asset_id' => $asset->id,
            'symptom'  => 'พอร์ต USB เสีย',
            'source'   => 'staff',
        ]);
    }

    public function test_staff_can_update_asset_status(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();

        Livewire::actingAs($staff)
            ->test(\App\Livewire\Qr\ScanAssetPage::class, ['asset' => $asset])
            ->call('updateStatus', AssetStatus::Repairing->value);

        $this->assertEquals(AssetStatus::Repairing, $asset->fresh()->status);
    }

    public function test_staff_can_move_asset_to_another_desk(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();
        $from  = Desk::factory()->create(['case_asset_id' => $asset->id]);
        $to    = Desk::factory()->create();

        Livewire::actingAs($staff)
            ->test(\App\Livewire\Qr\ScanAssetPage::class, ['asset' => $asset])
            ->call('openMoveForm')
            ->set('moveRoomId', (string) $to->room_id)
            ->set('moveDeskId', (string) $to->id)
            ->set('moveReason', 'ย้ายทดสอบ')
            ->call('submitMove')
            ->assertSet('showMoveForm', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('asset_movements', [
            'asset_id'     => $asset->id,
            'from_desk_id' => $from->id,
            'to_desk_id'   => $to->id,
        ]);
        $this->assertNull($from->fresh()->case_asset_id);
        $this->assertEquals($asset->id, $to->fresh()->case_asset_id);
    }

    public function test_staff_can_move_asset_to_storage(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();
        $from  = Desk::factory()->create(['case_asset_id' => $asset->id]);

        Livewire::actingAs($staff)
            ->test(\App\Livewire\Qr\ScanAssetPage::class, ['asset' => $asset])
            ->call('openMoveForm')
            ->set('moveRoomId', 'storage')
            ->set('moveDeskId', 'storage')
            ->set('moveReason', 'ถอดคืนคลัง')
            ->call('submitMove')
            ->assertSet('showMoveForm', false)
            ->assertHasNoErrors();

        $this->assertNull($from->fresh()->case_asset_id);
        $this->assertDatabaseHas('asset_movements', ['asset_id' => $asset->id, 'to_desk_id' => null]);
    }

    public function test_staff_can_complete_repair_ticket(): void
    {
        $staff  = $this->makeStaff();
        $asset  = Asset::factory()->caseUnit()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => $asset->id, 'status' => 'reported']);

        Livewire::actingAs($staff)
            ->test(\App\Livewire\Qr\ScanAssetPage::class, ['asset' => $asset])
            ->call('openCompleteForm', $ticket->id)
            ->set('actionsTaken', 'เปลี่ยนพัดลม CPU')
            ->set('partsUsed', 'พัดลม CPU')
            ->set('cost', '250')
            ->set('statusAfter', AssetStatus::InService->value)
            ->call('submitComplete')
            ->assertSet('showCompleteForm', false)
            ->assertHasNoErrors();

        $this->assertEquals(RepairTicketStatus::Completed, $ticket->fresh()->status);
        $this->assertEquals(AssetStatus::InService, $asset->fresh()->status);
        $this->assertDatabaseHas('repair_histories', [
            'asset_id'      => $asset->id,
            'actions_taken' => 'เปลี่ยนพัดลม CPU',
        ]);
    }

    public function test_staff_can_start_repair_ticket(): void
    {
        $staff  = $this->makeStaff();
        $asset  = Asset::factory()->caseUnit()->damaged()->create();
        $ticket = RepairTicket::factory()->create(['asset_id' => $asset->id, 'status' => 'reported']);

        Livewire::actingAs($staff)
            ->test(\App\Livewire\Qr\ScanAssetPage::class, ['asset' => $asset])
            ->call('startTicket', $ticket->id);

        $this->assertEquals(RepairTicketStatus::InProgress, $ticket->fresh()->status);
        $this->assertEquals(AssetStatus::Repairing, $asset->fresh()->status);
    }

    public function test_svg_endpoint_requires_auth(): void
    {
        $asset = Asset::factory()->caseUnit()->create();

        $this->get("/qr/asset/{$asset->qr_token}.svg")
            ->assertRedirectToRoute('qr.login');
    }

    public function test_svg_endpoint_returns_svg_for_staff(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();

        $this->actingAs($staff)
            ->get("/qr/asset/{$asset->qr_token}.svg")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }
}
