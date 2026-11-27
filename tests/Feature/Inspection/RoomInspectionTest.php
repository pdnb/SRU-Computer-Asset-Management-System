<?php

namespace Tests\Feature\Inspection;

use App\Enums\AssetStatus;
use App\Enums\FacilityCleanlinessOutcome;
use App\Enums\FacilityEquipmentOutcome;
use App\Enums\InspectionAssetOutcome;
use App\Enums\InspectionFollowupStatus;
use App\Enums\RepairTicketSource;
use App\Enums\RoomFacility;
use App\Enums\RoomInspectionItemStatus;
use App\Enums\RoomInspectionStatus;
use App\Enums\UserRole;
use App\Filament\Resources\InspectionFollowups\Pages\ListInspectionFollowups;
use App\Filament\Resources\RoomInspections\Pages\ListRoomInspections;
use App\Livewire\Inspection\RoomInspectionDeskPage;
use App\Livewire\Inspection\RoomInspectionSessionPage;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\RepairTicket;
use App\Models\Room;
use App\Models\RoomInspection;
use App\Models\RoomInspectionFacilityCheck;
use App\Models\RoomInspectionItemAsset;
use App\Models\User;
use App\Services\CancelRoomInspection;
use App\Services\CompleteInspectionDesk;
use App\Services\CompleteRoomInspection;
use App\Services\RecordFacilityChecks;
use App\Services\ResolveInspectionFollowup;
use App\Services\StartRoomInspection;
use App\Services\SyncRoomDesks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Tests\TestCase;

class RoomInspectionTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(): User
    {
        return User::factory()->staff()->create(['is_active' => true]);
    }

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    /**
     * @return array{room: Room, desk: Desk, case: Asset, monitor: Asset}
     */
    private function makeRoomWithDesk(): array
    {
        $room = Room::factory()->create(['student_desk_count' => 1]);
        SyncRoomDesks::sync($room);

        $case = Asset::factory()->caseUnit()->create(['status' => AssetStatus::InService]);
        $monitor = Asset::factory()->monitor()->create(['status' => AssetStatus::InService]);

        $desk = Desk::query()
            ->where('room_id', $room->id)
            ->where('desk_number', 1)
            ->first();

        $desk->update([
            'case_asset_id' => $case->id,
            'monitor_asset_id' => $monitor->id,
        ]);

        return [
            'room' => $room->fresh(),
            'desk' => $desk->fresh(['caseAsset', 'monitorAsset']),
            'case' => $case,
            'monitor' => $monitor,
        ];
    }

    private function completeAllDesks(RoomInspection $inspection, User $staff): void
    {
        foreach ($inspection->fresh()->items as $item) {
            $slots = [];

            foreach ($item->assets as $assetRow) {
                if (! $assetRow->isApplicable()) {
                    continue;
                }

                $slots[$assetRow->slot->value] = ['outcome' => InspectionAssetOutcome::Ok->value];
            }

            if ($slots !== []) {
                CompleteInspectionDesk::record($item, $slots, $staff);
            } else {
                $item->update([
                    'status' => RoomInspectionItemStatus::Checked,
                    'checked_at' => now(),
                    'checked_by' => $staff->id,
                ]);
            }
        }
    }

    /**
     * @param  array<string, array{outcome: string, note?: string|null}>|null  $overrides
     */
    private function completeAllFacilities(RoomInspection $inspection, User $staff, ?array $overrides = null): void
    {
        $results = [];

        foreach (RoomFacility::cases() as $facility) {
            $key = $facility->value;
            $results[$key] = $overrides[$key] ?? [
                'outcome' => $facility->isEquipment()
                    ? FacilityEquipmentOutcome::Ok->value
                    : FacilityCleanlinessOutcome::Clean->value,
            ];
        }

        RecordFacilityChecks::record($inspection->fresh(), $results, $staff);
    }

    public function test_staff_can_start_inspection(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();

        $this->actingAs($staff)
            ->get(route('inspection.start', $data['room']))
            ->assertRedirect();

        $this->assertDatabaseHas('room_inspections', [
            'room_id' => $data['room']->id,
            'inspector_id' => $staff->id,
            'status' => RoomInspectionStatus::InProgress->value,
        ]);

        $inspection = RoomInspection::first();
        $this->assertGreaterThan(0, $inspection->items()->count());
        $this->assertGreaterThan(0, RoomInspectionItemAsset::count());
        $this->assertSame(7, $inspection->facilityChecks()->count());
    }

    public function test_start_inspection_creates_facility_check_rows(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();

        $inspection = StartRoomInspection::start($data['room'], $staff);

        $this->assertSame(7, $inspection->facilityChecks()->count());
        $this->assertSame(
            count(RoomFacility::cases()),
            $inspection->facilityChecks()->whereNull('outcome')->count(),
        );
    }

    public function test_regular_user_cannot_start_inspection(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $data = $this->makeRoomWithDesk();

        $this->actingAs($user)
            ->get(route('inspection.start', $data['room']))
            ->assertForbidden();
    }

    public function test_starting_second_inspection_resumes_existing(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();

        $first = StartRoomInspection::start($data['room'], $staff);
        $second = StartRoomInspection::start($data['room'], $staff);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, RoomInspection::count());
    }

    public function test_damaged_outcome_creates_repair_ticket_and_sets_damaged_status(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $item = $inspection->items()->where('desk_id', $data['desk']->id)->first();

        CompleteInspectionDesk::record($item, [
            'case' => ['outcome' => InspectionAssetOutcome::Damaged->value, 'note' => 'ไม่ติด'],
            'monitor' => ['outcome' => InspectionAssetOutcome::Ok->value],
        ], $staff);

        $caseAssetRow = $item->assets()->where('slot', 'case')->first();

        $this->assertNotNull($caseAssetRow->repair_ticket_id);
        $this->assertDatabaseHas('repair_tickets', [
            'id' => $caseAssetRow->repair_ticket_id,
            'asset_id' => $data['case']->id,
            'source' => RepairTicketSource::RoomInspection->value,
        ]);

        $this->assertSame(AssetStatus::Damaged, $data['case']->fresh()->status);
    }

    public function test_damaged_with_existing_open_ticket_does_not_create_duplicate(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();

        RepairTicket::factory()->create([
            'asset_id' => $data['case']->id,
            'desk_id' => $data['desk']->id,
            'status' => 'reported',
        ]);

        $inspection = StartRoomInspection::start($data['room'], $staff);
        $item = $inspection->items()->where('desk_id', $data['desk']->id)->first();

        CompleteInspectionDesk::record($item, [
            'case' => ['outcome' => InspectionAssetOutcome::Damaged->value],
            'monitor' => ['outcome' => InspectionAssetOutcome::Ok->value],
        ], $staff);

        $this->assertSame(1, RepairTicket::where('asset_id', $data['case']->id)->count());

        $caseAssetRow = $item->assets()->where('slot', 'case')->first();
        $this->assertNull($caseAssetRow->repair_ticket_id);
    }

    public function test_missing_outcome_requires_note_and_opens_followup(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $item = $inspection->items()->where('desk_id', $data['desk']->id)->first();

        $this->expectException(\InvalidArgumentException::class);

        CompleteInspectionDesk::record($item, [
            'case' => ['outcome' => InspectionAssetOutcome::Missing->value],
            'monitor' => ['outcome' => InspectionAssetOutcome::Ok->value],
        ], $staff);
    }

    public function test_missing_with_note_opens_followup(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $item = $inspection->items()->where('desk_id', $data['desk']->id)->first();

        CompleteInspectionDesk::record($item, [
            'case' => ['outcome' => InspectionAssetOutcome::Missing->value, 'note' => 'หาไม่เจอ'],
            'monitor' => ['outcome' => InspectionAssetOutcome::Ok->value],
        ], $staff);

        $caseAssetRow = $item->assets()->where('slot', 'case')->first();

        $this->assertSame(InspectionFollowupStatus::Open, $caseAssetRow->fresh()->followup_status);
    }

    public function test_complete_inspection_requires_all_desks_checked(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);

        $this->expectException(\InvalidArgumentException::class);
        CompleteRoomInspection::complete($inspection, $staff);
    }

    public function test_complete_inspection_succeeds_when_all_desks_checked(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);

        $this->completeAllDesks($inspection, $staff);
        $this->completeAllFacilities($inspection->fresh(), $staff);

        $completed = CompleteRoomInspection::complete($inspection->fresh(), $staff);

        $this->assertSame(RoomInspectionStatus::Completed, $completed->status);
        $this->assertNotNull($completed->completed_at);
    }

    public function test_record_facility_checks_creates_missing_rows(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);

        $inspection->facilityChecks()->delete();
        $this->assertSame(0, $inspection->facilityChecks()->count());

        $this->completeAllDesks($inspection, $staff);
        $this->completeAllFacilities($inspection->fresh(), $staff);

        $this->assertSame(7, $inspection->fresh()->facilityChecks()->count());
        $this->assertSame(7, $inspection->fresh()->facilityCheckedCount());
    }

    public function test_facility_checks_blocked_until_desks_complete(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);

        $this->expectException(\InvalidArgumentException::class);
        $this->completeAllFacilities($inspection, $staff);
    }

    public function test_damaged_facility_requires_note(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $this->completeAllDesks($inspection, $staff);

        $this->expectException(\InvalidArgumentException::class);
        $this->completeAllFacilities($inspection->fresh(), $staff, [
            RoomFacility::Lighting->value => ['outcome' => FacilityEquipmentOutcome::Damaged->value],
        ]);
    }

    public function test_damaged_facility_with_note_opens_followup(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $this->completeAllDesks($inspection, $staff);

        $this->completeAllFacilities($inspection->fresh(), $staff, [
            RoomFacility::Lighting->value => [
                'outcome' => FacilityEquipmentOutcome::Damaged->value,
                'note' => 'ไฟกะพริบ',
            ],
        ]);

        $check = RoomInspectionFacilityCheck::query()
            ->where('room_inspection_id', $inspection->id)
            ->where('facility', RoomFacility::Lighting)
            ->first();

        $this->assertSame(InspectionFollowupStatus::Open, $check->fresh()->followup_status);
    }

    public function test_not_present_does_not_open_followup(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $this->completeAllDesks($inspection, $staff);

        $this->completeAllFacilities($inspection->fresh(), $staff, [
            RoomFacility::Projector->value => ['outcome' => FacilityEquipmentOutcome::NotPresent->value],
        ]);

        $check = RoomInspectionFacilityCheck::query()
            ->where('room_inspection_id', $inspection->id)
            ->where('facility', RoomFacility::Projector)
            ->first();

        $this->assertNull($check->fresh()->followup_status);
    }

    public function test_complete_inspection_requires_facilities(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $this->completeAllDesks($inspection, $staff);

        $this->expectException(\InvalidArgumentException::class);
        CompleteRoomInspection::complete($inspection->fresh(), $staff);
    }

    public function test_complete_inspection_with_facilities(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $this->completeAllDesks($inspection, $staff);
        $this->completeAllFacilities($inspection->fresh(), $staff);

        $completed = CompleteRoomInspection::complete($inspection->fresh(), $staff);

        $this->assertSame(RoomInspectionStatus::Completed, $completed->status);
    }

    public function test_admin_can_resolve_facility_followup(): void
    {
        $staff = $this->makeStaff();
        $admin = $this->makeAdmin();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $this->completeAllDesks($inspection, $staff);

        $this->completeAllFacilities($inspection->fresh(), $staff, [
            RoomFacility::Sound->value => [
                'outcome' => FacilityEquipmentOutcome::Damaged->value,
                'note' => 'ลำโพงเสียงแตก',
            ],
        ]);

        $check = RoomInspectionFacilityCheck::query()
            ->where('room_inspection_id', $inspection->id)
            ->where('facility', RoomFacility::Sound)
            ->first();

        $resolved = ResolveInspectionFollowup::resolveFacility($check, $admin, 'สั่งซ่อมแล้ว');

        $this->assertSame(InspectionFollowupStatus::Resolved, $resolved->followup_status);
        $this->assertSame($admin->id, $resolved->resolved_by);
    }

    public function test_admin_can_cancel_inspection(): void
    {
        $staff = $this->makeStaff();
        $admin = $this->makeAdmin();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);

        $cancelled = CancelRoomInspection::cancel($inspection, $admin, 'เริ่มผิดห้อง');

        $this->assertSame(RoomInspectionStatus::Cancelled, $cancelled->status);
        $this->assertSame($admin->id, $cancelled->cancelled_by);
    }

    public function test_admin_can_resolve_followup(): void
    {
        $staff = $this->makeStaff();
        $admin = $this->makeAdmin();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $item = $inspection->items()->where('desk_id', $data['desk']->id)->first();

        CompleteInspectionDesk::record($item, [
            'case' => ['outcome' => InspectionAssetOutcome::Missing->value, 'note' => 'หายไป'],
            'monitor' => ['outcome' => InspectionAssetOutcome::Ok->value],
        ], $staff);

        $caseAssetRow = $item->assets()->where('slot', 'case')->first();

        $resolved = ResolveInspectionFollowup::resolve($caseAssetRow, $admin, 'ย้ายไปคลังแล้ว');

        $this->assertSame(InspectionFollowupStatus::Resolved, $resolved->followup_status);
        $this->assertSame($admin->id, $resolved->resolved_by);
    }

    public function test_empty_desk_slots_do_not_block_completion(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create(['student_desk_count' => 0]);
        SyncRoomDesks::sync($room);

        $inspection = StartRoomInspection::start($room, $staff);
        $item = $inspection->items()->first();

        CompleteInspectionDesk::record($item, [], $staff);
        $this->completeAllFacilities($inspection->fresh(), $staff);

        $completed = CompleteRoomInspection::complete($inspection->fresh(), $staff);

        $this->assertSame(RoomInspectionStatus::Completed, $completed->status);
    }

    /**
     * @return array{room: Room, desks: Collection<int, Desk>}
     */
    private function makeRoomWithMultipleDesks(int $studentDeskCount = 2): array
    {
        $room = Room::factory()->create(['student_desk_count' => $studentDeskCount]);
        SyncRoomDesks::sync($room);

        $desks = Desk::query()
            ->where('room_id', $room->id)
            ->orderBy('desk_number')
            ->get();

        return [
            'room' => $room->fresh(),
            'desks' => $desks,
        ];
    }

    public function test_saving_desk_redirects_to_next_pending_desk(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithMultipleDesks();
        $inspection = StartRoomInspection::start($data['room'], $staff);

        $desk0 = $data['desks']->firstWhere('desk_number', 0);
        $desk1 = $data['desks']->firstWhere('desk_number', 1);

        Livewire::actingAs($staff)
            ->test(RoomInspectionDeskPage::class, ['roomInspection' => $inspection, 'desk' => $desk0])
            ->call('saveDesk')
            ->assertRedirect(route('inspection.desk', [$inspection, $desk1]));
    }

    public function test_saving_last_pending_desk_redirects_to_session(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithMultipleDesks();
        $inspection = StartRoomInspection::start($data['room'], $staff);

        $desks = $data['desks'];
        $lastDesk = $desks->sortByDesc('desk_number')->first();

        foreach ($desks as $desk) {
            if ($desk->id === $lastDesk->id) {
                continue;
            }

            $item = $inspection->items()->where('desk_id', $desk->id)->first();
            CompleteInspectionDesk::record($item, [], $staff);
        }

        Livewire::actingAs($staff)
            ->test(RoomInspectionDeskPage::class, ['roomInspection' => $inspection->fresh(), 'desk' => $lastDesk])
            ->call('saveDesk')
            ->assertRedirect(route('inspection.session', $inspection));
    }

    public function test_session_page_shows_progress(): void
    {
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);

        Livewire::actingAs($staff)
            ->test(RoomInspectionSessionPage::class, ['roomInspection' => $inspection])
            ->assertSee('ตรวจเช็คห้อง')
            ->assertSee($data['room']->name)
            ->assertSee($inspection->progressLabel())
            ->assertSee('สิ่งอำนวยความสะดวก');
    }

    public function test_session_page_shows_assigned_room_inspector(): void
    {
        $staff = $this->makeStaff();
        $responsible = User::factory()->staff()->create([
            'name' => 'ผู้รับผิดชอบตรวจห้องทดสอบ',
            'is_active' => true,
        ]);

        $data = $this->makeRoomWithDesk();
        $data['room']->update(['inspector_id' => $responsible->id]);

        $inspection = StartRoomInspection::start($data['room']->fresh(), $staff);

        Livewire::actingAs($staff)
            ->test(RoomInspectionSessionPage::class, ['roomInspection' => $inspection])
            ->assertSee('ผู้รับผิดชอบตรวจห้อง')
            ->assertSee('ผู้รับผิดชอบตรวจห้องทดสอบ');
    }

    public function test_admin_can_access_filament_inspection_list(): void
    {
        $admin = $this->makeAdmin();
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        StartRoomInspection::start($data['room'], $staff);

        $this->actingAs($admin);

        Livewire::test(ListRoomInspections::class)
            ->assertSuccessful()
            ->assertSee($data['room']->name);
    }

    public function test_admin_can_access_filament_followup_list(): void
    {
        $admin = $this->makeAdmin();
        $staff = $this->makeStaff();
        $data = $this->makeRoomWithDesk();
        $inspection = StartRoomInspection::start($data['room'], $staff);
        $item = $inspection->items()->where('desk_id', $data['desk']->id)->first();

        CompleteInspectionDesk::record($item, [
            'case' => ['outcome' => InspectionAssetOutcome::Missing->value, 'note' => 'หาย'],
            'monitor' => ['outcome' => InspectionAssetOutcome::Ok->value],
        ], $staff);

        $this->actingAs($admin);

        Livewire::test(ListInspectionFollowups::class)
            ->assertSuccessful()
            ->assertSee($data['case']->asset_code);
    }
}
