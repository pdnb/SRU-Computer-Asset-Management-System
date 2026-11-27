<?php

namespace Tests\Feature\Filament;

use App\Enums\InspectionFollowupStatus;
use App\Enums\RoomFacility;
use App\Enums\RoomInspectionItemStatus;
use App\Enums\RoomInspectionStatus;
use App\Enums\UserRole;
use App\Filament\Pages\RoomInspectionReport;
use App\Models\Building;
use App\Models\Desk;
use App\Models\Room;
use App\Models\RoomInspection;
use App\Models\RoomInspectionFacilityCheck;
use App\Models\RoomInspectionItem;
use App\Models\RoomInspectionItemAsset;
use App\Models\User;
use App\Services\RoomInspectionReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoomInspectionReportTest extends TestCase
{
    use RefreshDatabase;

    private const NOW = '2026-11-25 10:00:00';

    private const WEEK_START = '2026-11-23';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse(self::NOW, config('app.timezone')));
    }

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create(['is_active' => true]);
    }

    private function makeStaff(): User
    {
        return User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);
    }

    private function makeRoom(?Building $building = null, string $name = 'ห้อง 101'): Room
    {
        return Room::factory()->create([
            'building_id' => ($building ?? Building::factory()->create(['name' => 'อาคาร A']))->id,
            'name' => $name,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, string>  $assetOutcomes  slot => outcome
     * @param  array<string, string>  $facilityOutcomes  facility => outcome
     */
    private function makeInspection(
        Room $room,
        string $startedAt,
        RoomInspectionStatus $status = RoomInspectionStatus::Completed,
        array $assetOutcomes = [],
        array $facilityOutcomes = [],
    ): RoomInspection {
        $started = CarbonImmutable::parse($startedAt, config('app.timezone'));

        $inspection = RoomInspection::factory()->create([
            'room_id' => $room->id,
            'status' => $status,
            'started_at' => $started,
            'completed_at' => $status === RoomInspectionStatus::Completed ? $started->addMinutes(30) : null,
        ]);

        if ($assetOutcomes !== []) {
            $desk = Desk::factory()->create(['room_id' => $room->id]);
            $item = RoomInspectionItem::query()->create([
                'room_inspection_id' => $inspection->id,
                'desk_id' => $desk->id,
                'status' => RoomInspectionItemStatus::Checked,
                'checked_at' => $started->addMinutes(10),
            ]);

            foreach ($assetOutcomes as $slot => $outcome) {
                RoomInspectionItemAsset::query()->create([
                    'room_inspection_item_id' => $item->id,
                    'slot' => $slot,
                    'outcome' => $outcome,
                    'note' => $outcome === 'ok' ? null : "หมายเหตุ {$slot}",
                    'followup_status' => $outcome === 'missing' ? InspectionFollowupStatus::Open : null,
                ]);
            }
        }

        foreach ($facilityOutcomes as $facility => $outcome) {
            RoomInspectionFacilityCheck::query()->create([
                'room_inspection_id' => $inspection->id,
                'facility' => $facility,
                'outcome' => $outcome,
                'checked_at' => $started->addMinutes(20),
                'followup_status' => in_array($outcome, ['damaged', 'needs_cleaning'], true) ? InspectionFollowupStatus::Open : null,
            ]);
        }

        return $inspection;
    }

    private function service(?int $buildingId = null, ?int $roomId = null, string $weekStart = self::WEEK_START): RoomInspectionReportService
    {
        return RoomInspectionReport::makeService($weekStart, $buildingId, $roomId);
    }

    public function test_admin_can_view_weekly_report_page(): void
    {
        $room = $this->makeRoom();
        $this->makeInspection($room, '2026-11-24 09:00', assetOutcomes: ['case' => 'damaged']);

        $this->actingAs($this->makeAdmin());

        Livewire::test(RoomInspectionReport::class)
            ->assertSuccessful()
            ->assertSet('weekStart', self::WEEK_START)
            ->assertSee('สัปดาห์ที่ 48 · 23–29 พ.ย. 2569')
            ->assertSee('ห้อง 101')
            ->assertSee('หมายเหตุ case');
    }

    public function test_staff_cannot_access_weekly_report_page(): void
    {
        $this->actingAs($this->makeStaff())
            ->get(RoomInspectionReport::getUrl())
            ->assertForbidden();
    }

    public function test_week_boundaries_are_monday_to_sunday(): void
    {
        $room = $this->makeRoom();
        $this->makeInspection($room, '2026-11-22 23:59');
        $this->makeInspection($room, '2026-11-23 00:00');
        $this->makeInspection($room, '2026-11-29 23:59');
        $this->makeInspection($room, '2026-11-30 00:00');

        $summary = $this->service()->summary();

        $this->assertSame(2, $summary['total']);
        $this->assertSame(2, $summary['completed']);
    }

    public function test_any_date_snaps_to_monday_and_future_weeks_fall_back_to_current(): void
    {
        $this->assertSame('2026-11-16', RoomInspectionReport::resolveWeekStart('2026-11-22')->toDateString());
        $this->assertSame('2026-11-23', RoomInspectionReport::resolveWeekStart('2026-11-23')->toDateString());
        $this->assertSame(self::WEEK_START, RoomInspectionReport::resolveWeekStart('2027-01-10')->toDateString());
        $this->assertSame(self::WEEK_START, RoomInspectionReport::resolveWeekStart('not-a-date')->toDateString());
        $this->assertSame(self::WEEK_START, RoomInspectionReport::resolveWeekStart(null)->toDateString());
    }

    public function test_week_navigation_cannot_move_into_the_future(): void
    {
        $this->actingAs($this->makeAdmin());

        Livewire::test(RoomInspectionReport::class)
            ->call('shiftWeek', -1)
            ->assertSet('weekStart', '2026-11-16')
            ->set('weekStart', '2026-11-04')
            ->assertSet('weekStart', '2026-11-02')
            ->call('goToCurrentWeek')
            ->assertSet('weekStart', self::WEEK_START)
            ->call('shiftWeek', 1)
            ->assertSet('weekStart', self::WEEK_START);
    }

    public function test_building_and_room_filters_limit_the_report(): void
    {
        $buildingA = Building::factory()->create(['name' => 'อาคาร A']);
        $buildingB = Building::factory()->create(['name' => 'อาคาร B']);
        $roomA1 = $this->makeRoom($buildingA, 'ห้อง A1');
        $roomA2 = $this->makeRoom($buildingA, 'ห้อง A2');
        $roomB1 = $this->makeRoom($buildingB, 'ห้อง B1');

        $this->makeInspection($roomA1, '2026-11-24 09:00');
        $this->makeInspection($roomA2, '2026-11-24 10:00');
        $this->makeInspection($roomB1, '2026-11-24 11:00');

        $all = $this->service()->summary();
        $this->assertSame(3, $all['completed']);
        $this->assertSame(3, $all['roomsInScope']);

        $buildingSummary = $this->service($buildingA->id)->summary();
        $this->assertSame(2, $buildingSummary['completed']);
        $this->assertSame(2, $buildingSummary['roomsInScope']);

        $roomService = $this->service($buildingA->id, $roomA2->id);
        $this->assertSame(1, $roomService->summary()['completed']);
        $this->assertSame([$roomA2->id], $roomService->roomRows()->map(fn (array $row): int => $row['room']->id)->all());
    }

    public function test_previous_week_summary_is_reported_for_comparison(): void
    {
        $room = $this->makeRoom();
        $this->makeInspection($room, '2026-11-17 09:00', assetOutcomes: ['case' => 'damaged', 'monitor' => 'missing']);
        $this->makeInspection($room, '2026-11-18 09:00');
        $this->makeInspection($room, '2026-11-24 09:00');

        $service = $this->service();

        $this->assertSame(1, $service->summary()['completed']);
        $this->assertSame(0, $service->summary()['issues']);
        $this->assertSame(2, $service->previousWeekSummary()['completed']);
        $this->assertSame(2, $service->previousWeekSummary()['issues']);
    }

    public function test_cancelled_and_in_progress_inspections_are_excluded_from_outcome_counts(): void
    {
        $room = $this->makeRoom();
        $this->makeInspection($room, '2026-11-24 09:00', assetOutcomes: ['case' => 'ok', 'monitor' => 'damaged']);
        $this->makeInspection($room, '2026-11-24 10:00', RoomInspectionStatus::Cancelled, assetOutcomes: ['case' => 'missing']);
        $this->makeInspection($room, '2026-11-24 11:00', RoomInspectionStatus::InProgress, assetOutcomes: ['case' => 'damaged']);

        $service = $this->service();
        $summary = $service->summary();
        $assets = $service->assetOutcomeCounts();

        $this->assertSame(3, $summary['total']);
        $this->assertSame(1, $summary['completed']);
        $this->assertSame(1, $summary['inProgress']);
        $this->assertSame(1, $summary['cancelled']);
        $this->assertSame(1, $summary['issues']);

        $this->assertSame(1, $assets['case']['ok']);
        $this->assertSame(0, $assets['case']['damaged']);
        $this->assertSame(0, $assets['case']['missing']);
        $this->assertSame(1, $assets['case']['total']);
        $this->assertSame(1, $assets['monitor']['damaged']);
        $this->assertCount(1, $service->discrepancies());
    }

    public function test_facility_outcomes_and_room_rows_count_issues_and_followups(): void
    {
        $room = $this->makeRoom();
        $this->makeInspection(
            $room,
            '2026-11-25 08:00',
            assetOutcomes: ['case' => 'missing', 'monitor' => 'damaged'],
            facilityOutcomes: [
                RoomFacility::Lighting->value => 'damaged',
                RoomFacility::Projector->value => 'not_present',
                RoomFacility::Whiteboard->value => 'needs_cleaning',
                RoomFacility::RoomInterior->value => 'clean',
            ],
        );

        $service = $this->service();
        $facilities = collect($service->facilityOutcomeCounts())->keyBy(fn (array $row): string => $row['facility']->value);

        $this->assertSame(1, $facilities[RoomFacility::Lighting->value]['issues']);
        $this->assertSame(0, $facilities[RoomFacility::Projector->value]['issues']);
        $this->assertSame(1, $facilities[RoomFacility::Projector->value]['checked']);
        $this->assertSame(1, $facilities[RoomFacility::Whiteboard->value]['issues']);
        $this->assertSame(0, $facilities[RoomFacility::Sound->value]['checked']);

        $row = $service->roomRows()->first();
        $this->assertSame(1, $row['damaged']);
        $this->assertSame(1, $row['missing']);
        $this->assertSame(2, $row['facilityIssues']);
        $this->assertSame(3, $row['openFollowups']);
        $this->assertSame(4, $service->summary()['issues']);
        $this->assertCount(4, $service->discrepancies());

        $wednesday = collect($service->dailyBreakdown())->first(fn (array $day): bool => $day['date']->toDateString() === '2026-11-25');
        $this->assertSame(1, $wednesday['completed']);
        $this->assertSame(4, $wednesday['issues']);
    }

    public function test_uninspected_rooms_lists_active_rooms_without_a_completed_inspection(): void
    {
        $building = Building::factory()->create();
        $inspected = $this->makeRoom($building, 'ห้องตรวจแล้ว');
        $onlyInProgress = $this->makeRoom($building, 'ห้องกำลังตรวจ');
        $untouched = $this->makeRoom($building, 'ห้องยังไม่ตรวจ');
        Room::factory()->create(['building_id' => $building->id, 'is_active' => false]);

        $this->makeInspection($inspected, '2026-11-24 09:00');
        $this->makeInspection($onlyInProgress, '2026-11-24 09:00', RoomInspectionStatus::InProgress);

        $service = $this->service($building->id);

        $this->assertEqualsCanonicalizing(
            [$onlyInProgress->id, $untouched->id],
            $service->uninspectedRooms()->pluck('id')->all(),
        );
        $this->assertSame(33.3, $service->summary()['coveragePercent']);
    }

    public function test_room_summary_shows_responsible_inspector(): void
    {
        $room = $this->makeRoom();
        $inspector = $this->makeStaff();
        $inspector->update(['name' => 'ผู้รับผิดชอบรายงาน']);
        $room->update(['inspector_id' => $inspector->id]);
        $this->makeInspection($room, '2026-11-24 09:00');

        Livewire::actingAs($this->makeAdmin())
            ->test(RoomInspectionReport::class)
            ->assertSee('ผู้รับผิดชอบตรวจห้อง')
            ->assertSee('ผู้รับผิดชอบรายงาน');
    }

    public function test_uninspected_rooms_carry_responsible_inspector(): void
    {
        $room = $this->makeRoom();
        $inspector = $this->makeStaff();
        $inspector->update(['name' => 'ผู้รับผิดชอบห้องที่ยังไม่ตรวจ']);
        $room->update(['inspector_id' => $inspector->id]);

        $uninspected = $this->service()->uninspectedRooms()->firstWhere('id', $room->id);

        $this->assertNotNull($uninspected);
        $this->assertSame('ผู้รับผิดชอบห้องที่ยังไม่ตรวจ', $uninspected->inspector?->name);
    }

    public function test_pdf_view_shows_responsible_inspector(): void
    {
        $room = $this->makeRoom();
        $inspector = $this->makeStaff();
        $inspector->update(['name' => 'ผู้รับผิดชอบใน PDF']);
        $room->update(['inspector_id' => $inspector->id]);
        $this->makeInspection($room, '2026-11-24 09:00');

        $service = $this->service();

        $html = view('reports.room-inspection-pdf', [
            'summary' => $service->summary(),
            'previousSummary' => $service->previousWeekSummary(),
            'dailyBreakdown' => $service->dailyBreakdown(),
            'assetOutcomeCounts' => $service->assetOutcomeCounts(),
            'facilityOutcomeCounts' => $service->facilityOutcomeCounts(),
            'roomRows' => $service->roomRows(),
            'uninspectedRooms' => $service->uninspectedRooms(),
            'discrepancies' => $service->discrepancies(),
            'weekLabel' => $service->weekLabel(),
            'scopeLabel' => $service->scopeLabel(),
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('ผู้รับผิดชอบตรวจห้อง', $html);
        $this->assertStringContainsString('ผู้รับผิดชอบใน PDF', $html);
    }

    public function test_admin_can_export_weekly_pdf(): void
    {
        $room = $this->makeRoom();
        $this->makeInspection($room, '2026-11-24 09:00', assetOutcomes: ['case' => 'damaged']);

        $response = $this->actingAs($this->makeAdmin())
            ->get(route('admin.reports.room-inspection.pdf', ['week_start' => '2026-11-26']));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('room-inspection-weekly-2026-W48.pdf', (string) $response->headers->get('content-disposition'));
    }

    public function test_staff_cannot_export_weekly_pdf(): void
    {
        $this->actingAs($this->makeStaff())
            ->get(route('admin.reports.room-inspection.pdf'))
            ->assertForbidden();
    }

    public function test_weekly_pdf_rejects_room_outside_selected_building(): void
    {
        $room = $this->makeRoom();
        $otherBuilding = Building::factory()->create();

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.reports.room-inspection.pdf', [
                'building_id' => $otherBuilding->id,
                'room_id' => $room->id,
            ]))
            ->assertStatus(422);
    }
}
