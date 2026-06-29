<?php

namespace Tests\Feature\Qr;

use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\User;
use Database\Seeders\QrPrintTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrPrintOptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QrPrintTemplateSeeder::class);
    }

    public function test_guest_is_redirected_from_print_options_asset_page(): void
    {
        $asset = Asset::factory()->caseUnit()->create();

        $this->get(route('qr.print.options.asset', $asset))
            ->assertRedirectToRoute('qr.login');
    }

    public function test_regular_user_gets_403_on_print_options_asset_page(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'is_active' => true]);
        $asset = Asset::factory()->caseUnit()->create();

        $this->actingAs($user)
            ->get(route('qr.print.options.asset', $asset))
            ->assertForbidden();
    }

    public function test_staff_can_view_print_options_asset_page(): void
    {
        $staff = User::factory()->staff()->create();
        $asset = Asset::factory()->caseUnit()->create(['asset_code' => 'PC-001']);

        $this->actingAs($staff)
            ->get(route('qr.print.options.asset', $asset))
            ->assertOk()
            ->assertSee('ตั้งค่าก่อนพิมพ์ QR ครุภัณฑ์')
            ->assertSee('PC-001');
    }

    public function test_staff_can_view_print_options_desk_page(): void
    {
        $staff = User::factory()->staff()->create();
        $desk = Desk::factory()->create(['desk_number' => 3]);

        $this->actingAs($staff)
            ->get(route('qr.print.options.desk', $desk))
            ->assertOk()
            ->assertSee('ตั้งค่าก่อนพิมพ์ QR โต๊ะ');
    }

    public function test_scan_asset_page_shows_staff_print_actions_for_staff(): void
    {
        $staff = User::factory()->staff()->create();
        $asset = Asset::factory()->caseUnit()->create();

        $this->actingAs($staff)
            ->get(route('qr.asset', $asset->qr_token))
            ->assertOk()
            ->assertSee('พิมพ์ QR')
            ->assertSee('พิมพ์ QR (ตั้งค่า...)');
    }
}
