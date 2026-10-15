<?php

namespace Tests\Feature\Qr;

use App\Enums\AssetStatus;
use App\Enums\RepairTicketSource;
use App\Enums\UserRole;
use App\Livewire\Qr\ScanDeskPage;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\RepairTicket;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class DeskQrTest extends TestCase
{
    use RefreshDatabase;

    private function makeDesk(): Desk
    {
        $room = Room::factory()->create();

        return Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 1,
        ]);
    }

    private function makeDeskWithAssets(): Desk
    {
        $room = Room::factory()->create();
        $case = Asset::factory()->caseUnit()->create();
        $monitor = Asset::factory()->monitor()->create();

        return Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 2,
            'case_asset_id' => $case->id,
            'monitor_asset_id' => $monitor->id,
        ]);
    }

    public function test_desk_qr_page_returns_200_for_valid_token(): void
    {
        $desk = $this->makeDesk();

        $this->get("/d/{$desk->qr_token}")->assertOk();
    }

    public function test_desk_qr_page_shows_asset_code_when_set(): void
    {
        $desk = Desk::factory()->withAssetCode('DESK-777')->create();

        $this->get("/d/{$desk->qr_token}")
            ->assertOk()
            ->assertSee('รหัสครุภัณฑ์: DESK-777');
    }

    public function test_desk_qr_page_hides_asset_code_line_when_missing(): void
    {
        $desk = $this->makeDesk();

        $this->get("/d/{$desk->qr_token}")
            ->assertOk()
            ->assertDontSee('รหัสครุภัณฑ์:');
    }

    public function test_desk_qr_page_returns_404_for_unknown_token(): void
    {
        $this->get('/d/'.Str::uuid())->assertNotFound();
    }

    public function test_svg_endpoint_returns_svg_content_type(): void
    {
        $desk = $this->makeDesk();

        $this->get("/qr/desk/{$desk->qr_token}.svg")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_public_user_can_submit_report(): void
    {
        $desk = $this->makeDeskWithAssets();
        $assetId = $desk->caseAsset->id;

        Livewire::test(ScanDeskPage::class, ['desk' => $desk])
            ->call('openReportForm')
            ->set('selectedAssetId', $assetId)
            ->set('symptom', 'เครื่องไม่ติด')
            ->call('submitReport')
            ->assertSet('showReportForm', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('repair_tickets', [
            'asset_id' => $assetId,
            'symptom' => 'เครื่องไม่ติด',
            'source' => RepairTicketSource::PublicDeskQr->value,
        ]);
    }

    public function test_reporting_changes_asset_status_to_damaged(): void
    {
        $desk = $this->makeDeskWithAssets();
        $asset = $desk->caseAsset;
        $this->assertEquals(AssetStatus::InService, $asset->status);

        Livewire::test(ScanDeskPage::class, ['desk' => $desk])
            ->call('openReportForm')
            ->set('selectedAssetId', $asset->id)
            ->set('symptom', 'จอดับ')
            ->call('submitReport');

        $this->assertEquals(AssetStatus::Damaged, $asset->fresh()->status);
    }

    public function test_cannot_report_duplicate_open_ticket(): void
    {
        $desk = $this->makeDeskWithAssets();
        $asset = $desk->caseAsset;

        // Create an existing open ticket
        RepairTicket::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'reported',
            'ticket_no' => 'RT-99999999-0001',
            'symptom' => 'existing issue',
            'reported_at' => now(),
        ]);

        Livewire::test(ScanDeskPage::class, ['desk' => $desk])
            ->call('openReportForm')
            ->set('selectedAssetId', $asset->id)
            ->set('symptom', 'พยายามแจ้งซ้ำ')
            ->call('submitReport')
            ->assertSet('errorMessage', 'ครุภัณฑ์ชิ้นนี้มีใบงานซ่อมที่ยังเปิดอยู่แล้ว ไม่สามารถแจ้งซ้ำได้');

        $this->assertDatabaseCount('repair_tickets', 1);
    }

    public function test_staff_can_change_asset_status(): void
    {
        $staff = User::factory()->create([
            'role' => UserRole::Staff,
            'is_active' => true,
        ]);

        $desk = $this->makeDeskWithAssets();

        Livewire::actingAs($staff)
            ->test(ScanDeskPage::class, ['desk' => $desk])
            ->call('updateAssetStatus', $desk->caseAsset->id, AssetStatus::Repairing->value);

        $this->assertEquals(AssetStatus::Repairing, $desk->caseAsset->fresh()->status);
    }
}
