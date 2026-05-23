<?php

namespace Tests\Feature\Services;

use App\Enums\AssetStatus;
use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\User;
use App\Services\MoveAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class MoveAssetTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    }

    public function test_move_case_to_empty_desk_creates_movement_record(): void
    {
        $admin  = $this->makeAdmin();
        $asset  = Asset::factory()->caseUnit()->create();
        $from   = Desk::factory()->create(['case_asset_id' => $asset->id]);
        $to     = Desk::factory()->create();

        MoveAsset::move($asset, $to, 'ย้ายทดสอบ', $admin);

        // from desk slot cleared
        $this->assertNull($from->fresh()->case_asset_id);

        // to desk slot filled
        $this->assertEquals($asset->id, $to->fresh()->case_asset_id);

        // movement record exists
        $this->assertDatabaseHas('asset_movements', [
            'asset_id'     => $asset->id,
            'from_desk_id' => $from->id,
            'to_desk_id'   => $to->id,
            'moved_by'     => $admin->id,
            'reason'       => 'ย้ายทดสอบ',
        ]);
    }

    public function test_move_monitor_to_empty_desk(): void
    {
        $admin = $this->makeAdmin();
        $asset = Asset::factory()->monitor()->create();
        $from  = Desk::factory()->create(['monitor_asset_id' => $asset->id]);
        $to    = Desk::factory()->create();

        MoveAsset::move($asset, $to, 'เหตุผล', $admin);

        $this->assertNull($from->fresh()->monitor_asset_id);
        $this->assertEquals($asset->id, $to->fresh()->monitor_asset_id);
    }

    public function test_move_to_storage_clears_desk_slot(): void
    {
        $admin = $this->makeAdmin();
        $asset = Asset::factory()->caseUnit()->create();
        $from  = Desk::factory()->create(['case_asset_id' => $asset->id]);

        MoveAsset::move($asset, toDesk: null, reason: 'ถอดคืนคลัง', movedBy: $admin);

        $this->assertNull($from->fresh()->case_asset_id);

        $this->assertDatabaseHas('asset_movements', [
            'asset_id'     => $asset->id,
            'from_desk_id' => $from->id,
            'to_desk_id'   => null,
        ]);
    }

    public function test_move_from_storage_to_desk(): void
    {
        $admin = $this->makeAdmin();
        $asset = Asset::factory()->monitor()->create(); // not on any desk
        $to    = Desk::factory()->create();

        MoveAsset::move($asset, $to, 'นำออกจากคลัง', $admin);

        $this->assertEquals($asset->id, $to->fresh()->monitor_asset_id);

        $this->assertDatabaseHas('asset_movements', [
            'asset_id'     => $asset->id,
            'from_desk_id' => null,
            'to_desk_id'   => $to->id,
        ]);
    }

    public function test_rejects_move_when_target_slot_is_occupied(): void
    {
        $admin    = $this->makeAdmin();
        $asset    = Asset::factory()->caseUnit()->create();
        $other    = Asset::factory()->caseUnit()->create();
        $occupiedDesk = Desk::factory()->create(['case_asset_id' => $other->id]);

        $this->expectException(RuntimeException::class);

        MoveAsset::move($asset, $occupiedDesk, 'ควรล้มเหลว', $admin);
    }

    public function test_summary_returns_formatted_string(): void
    {
        $admin  = $this->makeAdmin();
        $asset  = Asset::factory()->caseUnit()->create(['asset_code' => 'CASE-001']);
        $from   = Desk::factory()->create(['case_asset_id' => $asset->id]);
        $to     = Desk::factory()->create();

        $movement = MoveAsset::move($asset, $to, 'ทดสอบ summary', $admin);

        $this->assertStringContainsString('CASE-001', $movement->summary());
        $this->assertStringContainsString($admin->name, $movement->summary());
    }
}
