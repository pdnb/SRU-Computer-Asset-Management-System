<?php

namespace Tests\Feature\Filament;

use App\Enums\AssetStatus;
use App\Enums\UserRole;
use App\Filament\Pages\DeskReadinessReport;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Desk;
use App\Models\Room;
use App\Models\User;
use App\Services\AdminDashboardStats;
use App\Services\DeskReadinessReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeskReadinessReportTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    /**
     * @return array{building: Building, room: Room}
     */
    private function makeBuildingWithRoom(): array
    {
        $building = Building::factory()->create(['name' => 'อาคาร A']);
        $room = Room::factory()->create([
            'building_id' => $building->id,
            'name' => 'ห้อง 101',
            'student_desk_count' => 2,
        ]);

        return compact('building', 'room');
    }

    private function seedDesksForRoom(Room $room): void
    {
        $greenCase = Asset::factory()->caseUnit()->create(['status' => AssetStatus::InService->value]);
        $greenMonitor = Asset::factory()->monitor()->create(['status' => AssetStatus::InService->value]);
        $yellowCase = Asset::factory()->caseUnit()->create(['status' => AssetStatus::Damaged->value]);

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
    }

    public function test_admin_can_access_report_page(): void
    {
        $admin = $this->makeAdmin();
        ['room' => $room] = $this->makeBuildingWithRoom();
        $this->seedDesksForRoom($room);

        $this->actingAs($admin)
            ->get(DeskReadinessReport::getUrl())
            ->assertOk();
    }

    public function test_staff_cannot_access_report_page(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);

        $this->actingAs($staff)
            ->get(DeskReadinessReport::getUrl())
            ->assertForbidden();
    }

    public function test_report_page_renders_summary_and_room_table(): void
    {
        $admin = $this->makeAdmin();
        ['room' => $room] = $this->makeBuildingWithRoom();
        $this->seedDesksForRoom($room);

        Livewire::actingAs($admin)
            ->test(DeskReadinessReport::class)
            ->assertOk()
            ->assertSee('รายงานความพร้อมโต๊ะ/ห้อง')
            ->assertSee('ห้อง 101')
            ->assertSee('อาคาร A')
            ->assertSee('50%');
    }

    public function test_building_filter_limits_rooms(): void
    {
        $admin = $this->makeAdmin();

        $buildingA = Building::factory()->create(['name' => 'อาคาร A']);
        $buildingB = Building::factory()->create(['name' => 'อาคาร B']);

        $roomA = Room::factory()->create(['building_id' => $buildingA->id, 'name' => 'ห้อง A']);
        $roomB = Room::factory()->create(['building_id' => $buildingB->id, 'name' => 'ห้อง B']);

        $this->seedDesksForRoom($roomA);
        $this->seedDesksForRoom($roomB);

        Livewire::actingAs($admin)
            ->test(DeskReadinessReport::class)
            ->set('buildingId', $buildingA->id)
            ->assertSee('ห้อง A')
            ->assertDontSee('ห้อง B');
    }

    public function test_room_filter_shows_desk_grid(): void
    {
        $admin = $this->makeAdmin();
        ['building' => $building, 'room' => $room] = $this->makeBuildingWithRoom();
        $this->seedDesksForRoom($room);

        Livewire::actingAs($admin)
            ->test(DeskReadinessReport::class)
            ->set('buildingId', $building->id)
            ->set('roomId', $room->id)
            ->assertSee('ผังโต๊ะ — ห้อง 101')
            ->assertSee('โต๊ะผู้สอน');
    }

    public function test_desk_counts_match_dashboard_when_unfiltered(): void
    {
        ['room' => $room] = $this->makeBuildingWithRoom();
        $this->seedDesksForRoom($room);

        $dashboardCounts = AdminDashboardStats::campusDeskCounts();
        $reportCounts = (new DeskReadinessReportService)->deskCounts();

        $this->assertSame($dashboardCounts, $reportCounts);
    }

    public function test_asset_slot_counts_separate_case_and_monitor(): void
    {
        ['room' => $room] = $this->makeBuildingWithRoom();
        $this->seedDesksForRoom($room);

        $deskCounts = (new DeskReadinessReportService)->deskCounts();
        $assetSlotCounts = (new DeskReadinessReportService)->assetSlotCounts();

        $this->assertSame(1, $deskCounts['green']);
        $this->assertSame(0, $deskCounts['yellow']);
        $this->assertSame(1, $deskCounts['red']);

        $this->assertSame(
            ['green' => 1, 'yellow' => 1, 'red' => 0, 'gray' => 0, 'total' => 2, 'readinessPercent' => 50.0],
            $assetSlotCounts['case'],
        );
        $this->assertSame(
            ['green' => 1, 'yellow' => 0, 'red' => 0, 'gray' => 1, 'total' => 2, 'readinessPercent' => 50.0],
            $assetSlotCounts['monitor'],
        );
    }

    public function test_report_page_renders_asset_slot_breakdown(): void
    {
        $admin = $this->makeAdmin();
        ['room' => $room] = $this->makeBuildingWithRoom();
        $this->seedDesksForRoom($room);

        Livewire::actingAs($admin)
            ->test(DeskReadinessReport::class)
            ->assertOk()
            ->assertSee('จำแนกตามประเภทครุภัณฑ์')
            ->assertSee('เคส')
            ->assertSee('หน้าจอ');
    }

    public function test_admin_can_export_pdf(): void
    {
        $admin = $this->makeAdmin();
        ['room' => $room] = $this->makeBuildingWithRoom();
        $this->seedDesksForRoom($room);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.desk-readiness.pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_staff_cannot_export_pdf(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);

        $this->actingAs($staff)
            ->get(route('admin.reports.desk-readiness.pdf'))
            ->assertForbidden();
    }

    public function test_pdf_export_with_room_filter(): void
    {
        $admin = $this->makeAdmin();
        ['building' => $building, 'room' => $room] = $this->makeBuildingWithRoom();
        $this->seedDesksForRoom($room);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.desk-readiness.pdf', [
                'building_id' => $building->id,
                'room_id' => $room->id,
            ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}
