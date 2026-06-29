<?php

namespace Tests\Feature\Qr;

use App\Enums\QrPrintTemplateType;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\QrPrintTemplate;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\QrPrintTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrPrintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QrPrintTemplateSeeder::class);
    }

    private function makeStaff(): User
    {
        return User::factory()->create(['role' => UserRole::Staff, 'is_active' => true]);
    }

    private function makeUser(): User
    {
        return User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
    }

    private function makeRoomWithDesks(int $count = 2): Room
    {
        $room = Room::factory()->create(['student_desk_count' => $count]);

        for ($i = 1; $i <= $count; $i++) {
            Desk::factory()->create(['room_id' => $room->id, 'desk_number' => $i, 'is_active' => true]);
        }

        return $room;
    }

    private function assertPdf($response): void
    {
        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', $response->headers->get('Content-Type'));
    }

    // ─── Auth guards ──────────────────────────────────────────────────────────

    public function test_guest_is_redirected_from_bulk_desk_print(): void
    {
        $desk = Desk::factory()->create();

        $this->get("/print/desks?ids={$desk->id}")->assertRedirectToRoute('qr.login');
    }

    public function test_guest_is_redirected_from_bulk_asset_print(): void
    {
        $asset = Asset::factory()->caseUnit()->create();

        $this->get("/print/assets?ids={$asset->id}")->assertRedirectToRoute('qr.login');
    }

    public function test_regular_user_gets_403_on_bulk_desk_print(): void
    {
        $user = $this->makeUser();
        $desk = Desk::factory()->create();

        $this->actingAs($user)->get("/print/desks?ids={$desk->id}")->assertForbidden();
    }

    public function test_regular_user_gets_403_on_bulk_asset_print(): void
    {
        $user = $this->makeUser();
        $asset = Asset::factory()->caseUnit()->create();

        $this->actingAs($user)->get("/print/assets?ids={$asset->id}")->assertForbidden();
    }

    // ─── Bulk by ids ──────────────────────────────────────────────────────────

    public function test_staff_can_print_multiple_desks_by_ids(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create();
        $d1 = Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 1]);
        $d2 = Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 2]);

        $this->assertPdf(
            $this->actingAs($staff)->get("/print/desks?ids={$d1->id},{$d2->id}")
        );
    }

    public function test_staff_can_print_multiple_assets_by_ids(): void
    {
        $staff = $this->makeStaff();
        $a1 = Asset::factory()->caseUnit()->create(['asset_code' => 'PC-001']);
        $a2 = Asset::factory()->monitor()->create(['asset_code' => 'MN-001']);

        $this->assertPdf(
            $this->actingAs($staff)->get("/print/assets?ids={$a1->id},{$a2->id}")
        );
    }

    // ─── Room scope ───────────────────────────────────────────────────────────

    public function test_staff_can_print_all_desks_in_room(): void
    {
        $staff = $this->makeStaff();
        $room = $this->makeRoomWithDesks(3);

        $this->assertPdf(
            $this->actingAs($staff)->get("/print/desks?room={$room->id}")
        );
    }

    public function test_staff_can_print_all_assets_in_room(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create();
        $case = Asset::factory()->caseUnit()->create();
        $monitor = Asset::factory()->monitor()->create();

        Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => 1,
            'case_asset_id' => $case->id,
            'monitor_asset_id' => $monitor->id,
            'is_active' => true,
        ]);

        $this->assertPdf(
            $this->actingAs($staff)->get("/print/assets?room={$room->id}")
        );
    }

    public function test_inactive_desks_are_excluded_from_room_print(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create();

        Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 1, 'is_active' => true]);
        Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 2, 'is_active' => false]);

        // Only 1 active desk → should succeed (PDF, not 404)
        $this->assertPdf(
            $this->actingAs($staff)->get("/print/desks?room={$room->id}")
        );
    }

    // ─── Edge cases ───────────────────────────────────────────────────────────

    public function test_no_params_returns_404_for_desks(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff)->get('/print/desks')->assertNotFound();
    }

    public function test_no_params_returns_404_for_assets(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff)->get('/print/assets')->assertNotFound();
    }

    public function test_empty_ids_string_returns_404_for_desks(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff)->get('/print/desks?ids=')->assertNotFound();
    }

    public function test_nonexistent_room_returns_404_for_desks(): void
    {
        $staff = $this->makeStaff();

        $this->actingAs($staff)->get('/print/desks?room=999999')->assertNotFound();
    }

    public function test_room_with_no_active_desks_returns_404(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create();

        Desk::factory()->create(['room_id' => $room->id, 'is_active' => false]);

        $this->actingAs($staff)->get("/print/desks?room={$room->id}")->assertNotFound();
    }

    public function test_room_with_desks_but_no_assets_returns_404_for_asset_print(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create();

        Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 1, 'is_active' => true]);

        $this->actingAs($staff)->get("/print/assets?room={$room->id}")->assertNotFound();
    }

    // ─── Single-record routes ─────────────────────────────────────────────────

    public function test_single_desk_print_route_returns_pdf(): void
    {
        $staff = $this->makeStaff();
        $room = Room::factory()->create();
        $desk = Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 1]);

        $this->assertPdf(
            $this->actingAs($staff)->get("/print/desk/{$desk->id}")
        );
    }

    public function test_single_asset_print_route_returns_pdf(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();

        $this->assertPdf(
            $this->actingAs($staff)->get("/print/asset/{$asset->id}")
        );
    }

    public function test_staff_can_print_assets_with_specific_template(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();

        $template = QrPrintTemplate::defaultForType(QrPrintTemplateType::Asset);

        $this->assertPdf(
            $this->actingAs($staff)->get("/print/assets?ids={$asset->id}&template={$template->id}")
        );
    }

    public function test_mismatched_template_type_returns_404(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();
        $deskTemplate = QrPrintTemplate::defaultForType(QrPrintTemplateType::Desk);

        $this->actingAs($staff)
            ->get("/print/assets?ids={$asset->id}&template={$deskTemplate->id}")
            ->assertNotFound();
    }

    public function test_staff_can_print_assets_with_sheet_overrides(): void
    {
        $staff = $this->makeStaff();
        $asset = Asset::factory()->caseUnit()->create();

        $this->assertPdf(
            $this->actingAs($staff)->get("/print/assets?ids={$asset->id}&columns=2&margin=8&gap=4&orientation=portrait")
        );
    }
}
