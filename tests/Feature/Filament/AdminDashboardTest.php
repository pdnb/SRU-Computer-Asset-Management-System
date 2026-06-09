<?php

namespace Tests\Feature\Filament;

use App\Enums\ApprovalStatus;
use App\Enums\AssetStatus;
use App\Enums\RepairTicketStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\ApprovalQueue\Pages\ListApprovalQueue;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\DisposalRequest;
use App\Models\MovementRequest;
use App\Models\RepairTicket;
use App\Models\Room;
use App\Models\User;
use App\Services\AdminDashboardStats;
use App\Services\ReviewDisposalRequest;
use App\Services\ReviewMovementRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    private function makeRoomWithDesks(): Room
    {
        $room = Room::factory()->create(['student_desk_count' => 3]);

        $greenCase = Asset::factory()->caseUnit()->create(['status' => AssetStatus::InService->value]);
        $greenMonitor = Asset::factory()->monitor()->create(['status' => AssetStatus::InService->value]);
        $yellowCase = Asset::factory()->caseUnit()->create(['status' => AssetStatus::Damaged->value]);
        $redMonitor = Asset::factory()->monitor()->create(['status' => AssetStatus::Disposed->value]);

        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 0,
            'case_asset_id' => $greenCase->id,
            'monitor_asset_id' => $greenMonitor->id,
            'is_active' => true,
        ]);

        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 1,
            'case_asset_id' => $yellowCase->id,
            'monitor_asset_id' => null,
            'is_active' => true,
        ]);

        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 2,
            'case_asset_id' => null,
            'monitor_asset_id' => $redMonitor->id,
            'is_active' => true,
        ]);

        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 3,
            'is_active' => true,
        ]);

        return $room;
    }

    public function test_admin_can_access_dashboard(): void
    {
        $admin = $this->makeAdmin();
        $this->makeRoomWithDesks();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_dashboard_page_renders_overview_widgets(): void
    {
        $admin = $this->makeAdmin();
        $this->makeRoomWithDesks();

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertSee('ภาพรวมระบบ');
    }

    public function test_campus_desk_counts_and_readiness_percent(): void
    {
        $this->makeRoomWithDesks();

        $counts = AdminDashboardStats::campusDeskCounts();

        $this->assertSame(1, $counts['green']);
        $this->assertSame(0, $counts['yellow']);
        $this->assertSame(3, $counts['red']);
        $this->assertSame(0, $counts['gray']);
        $this->assertSame(4, $counts['total']);
        $this->assertSame(25.0, $counts['readinessPercent']);
    }

    public function test_rooms_needing_attention_sorted_by_severity(): void
    {
        $problemRoom = $this->makeRoomWithDesks();

        $healthyRoom = Room::factory()->create(['student_desk_count' => 1]);

        Desk::factory()->create([
            'room_id' => $healthyRoom->id,
            'desk_number' => 0,
            'case_asset_id' => Asset::factory()->caseUnit()->create()->id,
            'monitor_asset_id' => Asset::factory()->monitor()->create()->id,
            'is_active' => true,
        ]);

        Desk::factory()->create([
            'room_id' => $healthyRoom->id,
            'desk_number' => 1,
            'case_asset_id' => Asset::factory()->caseUnit()->create()->id,
            'monitor_asset_id' => Asset::factory()->monitor()->create()->id,
            'is_active' => true,
        ]);

        $rooms = AdminDashboardStats::roomsNeedingAttention();

        $this->assertCount(1, $rooms);
        $this->assertSame($problemRoom->id, $rooms->first()->id);
        $this->assertSame(300, $rooms->first()->attention_score);
    }

    public function test_approve_movement_request_moves_asset_and_clears_pending_count(): void
    {
        $admin = $this->makeAdmin();
        $room = Room::factory()->create(['student_desk_count' => 1]);

        $asset = Asset::factory()->caseUnit()->create(['status' => AssetStatus::InService->value]);
        $monitor = Asset::factory()->monitor()->create(['status' => AssetStatus::InService->value]);
        $targetMonitor = Asset::factory()->monitor()->create(['status' => AssetStatus::Spare->value]);

        $fromDesk = Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 0,
            'case_asset_id' => $asset->id,
            'monitor_asset_id' => $monitor->id,
            'is_active' => true,
        ]);

        $toDesk = Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 1,
            'case_asset_id' => null,
            'monitor_asset_id' => $targetMonitor->id,
            'is_active' => true,
        ]);

        $request = MovementRequest::create([
            'asset_id' => $asset->id,
            'from_desk_id' => $fromDesk->id,
            'to_desk_id' => $toDesk->id,
            'reason' => 'ย้ายเคสไปโต๊ะผู้เรียน',
            'status' => ApprovalStatus::Pending->value,
            'requested_by' => $admin->id,
        ]);

        $this->assertSame(1, AdminDashboardStats::pendingApprovalCount());

        ReviewMovementRequest::approve($request->fresh(), $admin);

        $request->refresh();
        $fromDesk->refresh();
        $toDesk->refresh();

        $this->assertSame(ApprovalStatus::Approved, $request->status);
        $this->assertNull($fromDesk->case_asset_id);
        $this->assertSame($asset->id, $toDesk->case_asset_id);
        $this->assertSame(0, AdminDashboardStats::pendingApprovalCount());
    }

    public function test_approve_disposal_request_updates_asset_status(): void
    {
        $admin = $this->makeAdmin();
        $asset = Asset::factory()->caseUnit()->create(['status' => AssetStatus::Damaged->value]);

        $request = DisposalRequest::create([
            'asset_id' => $asset->id,
            'reason' => 'เสียหายไม่คุ้มซ่อม',
            'status' => ApprovalStatus::Pending->value,
            'requested_by' => $admin->id,
        ]);

        ReviewDisposalRequest::approve($request->fresh(), $admin);

        $request->refresh();
        $asset->refresh();

        $this->assertSame(ApprovalStatus::Approved, $request->status);
        $this->assertSame(AssetStatus::Disposed, $asset->status);
        $this->assertNotNull($asset->disposed_at);
        $this->assertSame(0, AdminDashboardStats::pendingApprovalCount());
    }

    public function test_open_repair_ticket_count(): void
    {
        RepairTicket::factory()->create(['status' => RepairTicketStatus::Reported->value]);
        RepairTicket::factory()->create(['status' => RepairTicketStatus::InProgress->value]);
        RepairTicket::factory()->create(['status' => RepairTicketStatus::Completed->value]);

        $this->assertSame(2, AdminDashboardStats::openRepairTicketCount());
    }

    public function test_approval_queue_page_lists_pending_requests(): void
    {
        $admin = $this->makeAdmin();
        $asset = Asset::factory()->caseUnit()->create();

        DisposalRequest::create([
            'asset_id' => $asset->id,
            'reason' => 'ทดสอบคิวอนุมัติ',
            'status' => ApprovalStatus::Pending->value,
            'requested_by' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(ListApprovalQueue::class)
            ->assertOk()
            ->assertSee('จำหน่าย')
            ->assertSee($asset->asset_code);
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_regular_user_cannot_access_dashboard(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }
}
