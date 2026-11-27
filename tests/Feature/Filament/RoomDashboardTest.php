<?php

namespace Tests\Feature\Filament;

use App\Enums\AssetStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomDeskGridLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    private function makeStaff(): User
    {
        return User::factory()->staff()->create(['is_active' => true]);
    }

    private function makeUser(): User
    {
        return User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
    }

    /**
     * สร้างห้องพร้อมโต๊ะ 0–3 + assets สถานะต่างกัน
     */
    private function makeRoomWithDesks(): Room
    {
        $room = Room::factory()->create(['student_desk_count' => 3]);

        $greenCase = Asset::factory()->caseUnit()->create(['status' => AssetStatus::InService->value]);
        $greenMonitor = Asset::factory()->monitor()->create(['status' => AssetStatus::InService->value]);
        $yellowCase = Asset::factory()->caseUnit()->create(['status' => AssetStatus::Damaged->value]);
        $redMonitor = Asset::factory()->monitor()->create(['status' => AssetStatus::Disposed->value]);

        // โต๊ะ 0 — ผู้สอน (เขียว)
        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 0,
            'label' => 'โต๊ะผู้สอน',
            'case_asset_id' => $greenCase->id,
            'monitor_asset_id' => $greenMonitor->id,
            'is_active' => true,
        ]);

        // โต๊ะ 1 — เหลือง
        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 1,
            'case_asset_id' => $yellowCase->id,
            'monitor_asset_id' => null,
            'is_active' => true,
        ]);

        // โต๊ะ 2 — แดง
        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 2,
            'case_asset_id' => null,
            'monitor_asset_id' => $redMonitor->id,
            'is_active' => true,
        ]);

        // โต๊ะ 3 — เทา (ว่าง)
        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 3,
            'is_active' => true,
        ]);

        return $room;
    }

    // ─── Access control ───────────────────────────────────────────────

    public function test_admin_can_access_room_dashboard(): void
    {
        $admin = $this->makeAdmin();
        $room = $this->makeRoomWithDesks();

        $this->actingAs($admin)
            ->get("/admin/rooms/{$room->id}/dashboard")
            ->assertOk();
    }

    public function test_staff_cannot_access_filament_panel(): void
    {
        $staff = $this->makeStaff();
        $room = $this->makeRoomWithDesks();

        $this->actingAs($staff)
            ->get("/admin/rooms/{$room->id}/dashboard")
            ->assertForbidden();
    }

    public function test_regular_user_cannot_access_filament_panel(): void
    {
        $user = $this->makeUser();
        $room = $this->makeRoomWithDesks();

        $this->actingAs($user)
            ->get("/admin/rooms/{$room->id}/dashboard")
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $room = $this->makeRoomWithDesks();

        $this->get("/admin/rooms/{$room->id}/dashboard")
            ->assertRedirect('/admin/login');
    }

    public function test_unknown_room_returns_404(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get('/admin/rooms/99999/dashboard')
            ->assertNotFound();
    }

    // ─── RoomDeskGridLayout service ───────────────────────────────────

    public function test_grid_layout_separates_instructor_and_students(): void
    {
        $room = $this->makeRoomWithDesks();
        $layout = RoomDeskGridLayout::forRoom($room);

        $this->assertNotNull($layout['instructor']);
        $this->assertSame(0, $layout['instructor']->desk_number);
        $this->assertCount(3, $layout['students']);
        $this->assertTrue($layout['students']->every(fn ($d) => $d->desk_number > 0));
    }

    public function test_summary_counts_are_correct(): void
    {
        $room = $this->makeRoomWithDesks();
        $layout = RoomDeskGridLayout::forRoom($room);

        $all = collect([$layout['instructor']])->merge($layout['students'])->filter()->values();
        $summary = RoomDeskGridLayout::summaryCounts($all);

        // โต๊ะ 0: green, โต๊ะ 1–3: red (ครุภัณฑ์ไม่ครบ 2 ชิ้น)
        $this->assertSame(1, $summary['green']);
        $this->assertSame(0, $summary['yellow']);
        $this->assertSame(3, $summary['red']);
        $this->assertSame(0, $summary['gray']);
    }

    public function test_asset_slot_summary_counts_are_correct(): void
    {
        $room = $this->makeRoomWithDesks();
        $layout = RoomDeskGridLayout::forRoom($room);

        $all = collect([$layout['instructor']])->merge($layout['students'])->filter()->values();
        $slotCounts = RoomDeskGridLayout::assetSlotSummaryCounts($all);

        $this->assertSame(
            ['green' => 1, 'yellow' => 1, 'red' => 0, 'gray' => 2],
            $slotCounts['case'],
        );
        $this->assertSame(
            ['green' => 1, 'yellow' => 0, 'red' => 1, 'gray' => 2],
            $slotCounts['monitor'],
        );
    }

    public function test_incomplete_desk_with_healthy_asset_is_critical(): void
    {
        $room = Room::factory()->create(['student_desk_count' => 1]);

        $greenCase = Asset::factory()->caseUnit()->create(['status' => AssetStatus::InService->value]);

        $desk = Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 1,
            'case_asset_id' => $greenCase->id,
            'is_active' => true,
        ]);

        $desk->load(['caseAsset', 'monitorAsset']);

        $this->assertSame('red', $desk->aggregateTrafficLightColor());
    }

    public function test_complete_desk_with_both_assets_in_service_is_green(): void
    {
        $room = Room::factory()->create(['student_desk_count' => 1]);

        $greenCase = Asset::factory()->caseUnit()->create(['status' => AssetStatus::InService->value]);
        $greenMonitor = Asset::factory()->monitor()->create(['status' => AssetStatus::InService->value]);

        $desk = Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 1,
            'case_asset_id' => $greenCase->id,
            'monitor_asset_id' => $greenMonitor->id,
            'is_active' => true,
        ]);

        $desk->load(['caseAsset', 'monitorAsset']);

        $this->assertSame('green', $desk->aggregateTrafficLightColor());
    }

    public function test_chunk_students_respects_column_constant(): void
    {
        $room = Room::factory()->create(['student_desk_count' => 12]);
        for ($i = 1; $i <= 12; $i++) {
            Desk::factory()->create(['room_id' => $room->id, 'desk_number' => $i, 'is_active' => true]);
        }

        $layout = RoomDeskGridLayout::forRoom($room);
        $chunked = RoomDeskGridLayout::chunkStudents($layout['students']);

        // 12 โต๊ะ / 6 คอลัมน์ = 2 แถว
        $this->assertCount(2, $chunked);
        $this->assertCount(RoomDeskGridLayout::STUDENT_COLUMNS, $chunked->first());
    }

    // ─── Dashboard page renders desk numbers ──────────────────────────

    public function test_dashboard_shows_assigned_room_inspector(): void
    {
        $admin = $this->makeAdmin();
        $inspector = User::factory()->staff()->create([
            'name' => 'ผู้รับผิดชอบแดชบอร์ด',
            'is_active' => true,
        ]);
        $room = $this->makeRoomWithDesks();
        $room->update(['inspector_id' => $inspector->id]);

        $this->actingAs($admin)
            ->get("/admin/rooms/{$room->id}/dashboard")
            ->assertOk()
            ->assertSee('ผู้รับผิดชอบตรวจห้อง')
            ->assertSee('ผู้รับผิดชอบแดชบอร์ด');
    }

    public function test_dashboard_shows_no_inspector_placeholder(): void
    {
        $admin = $this->makeAdmin();
        $room = $this->makeRoomWithDesks();

        $this->actingAs($admin)
            ->get("/admin/rooms/{$room->id}/dashboard")
            ->assertOk()
            ->assertSee('ผู้รับผิดชอบตรวจห้อง: ยังไม่กำหนด');
    }

    public function test_dashboard_renders_desk_numbers_in_html(): void
    {
        $admin = $this->makeAdmin();
        $room = $this->makeRoomWithDesks();

        $html = $this->actingAs($admin)
            ->get("/admin/rooms/{$room->id}/dashboard")
            ->assertOk()
            ->getContent();

        // เลขโต๊ะ 0–3 ต้องปรากฏในหน้า
        foreach ([0, 1, 2, 3] as $deskNumber) {
            $this->assertStringContainsString((string) $deskNumber, $html);
        }
    }
}
