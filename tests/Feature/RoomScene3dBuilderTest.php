<?php

namespace Tests\Feature;

use App\Models\AgentDevice;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomScene3dBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomScene3dBuilderTest extends TestCase
{
    use RefreshDatabase;

    private function deskWithAssets(Room $room, int $deskNumber, ?Asset $case = null, ?Asset $monitor = null): Desk
    {
        return Desk::factory()->create([
            'room_id' => $room->id,
            'desk_number' => $deskNumber,
            'case_asset_id' => $case?->id,
            'monitor_asset_id' => $monitor?->id,
        ]);
    }

    public function test_it_positions_instructor_and_student_desks_in_rows_of_six(): void
    {
        $room = Room::factory()->create(['student_desk_count' => 8]);

        foreach (range(0, 8) as $deskNumber) {
            $this->deskWithAssets($room, $deskNumber);
        }

        $scene = RoomScene3dBuilder::build($room);
        $desks = collect($scene['desks'])->keyBy('number');

        $this->assertSame(6, $scene['columns']);
        $this->assertCount(9, $scene['desks']);
        $this->assertTrue($desks[0]['isInstructor']);
        $this->assertSame([0, 0], [$desks[0]['row'], $desks[0]['col']]);
        $this->assertSame([1, 0], [$desks[1]['row'], $desks[1]['col']]);
        $this->assertSame([1, 5], [$desks[6]['row'], $desks[6]['col']]);
        $this->assertSame([2, 0], [$desks[7]['row'], $desks[7]['col']]);
        $this->assertSame([2, 1], [$desks[8]['row'], $desks[8]['col']]);
    }

    public function test_it_includes_status_colors_and_asset_details(): void
    {
        $room = Room::factory()->create();
        $case = Asset::factory()->caseUnit()->damaged()->create(['asset_code' => 'CASE-001']);
        $monitor = Asset::factory()->monitor()->create(['asset_code' => 'MON-001']);
        $desk = $this->deskWithAssets($room, 1, $case, $monitor);
        $emptyDesk = $this->deskWithAssets($room, 2);

        $desks = collect(RoomScene3dBuilder::build($room)['desks'])->keyBy('id');

        $this->assertSame($desk->aggregateTrafficLightColor(), $desks[$desk->id]['color']);
        $this->assertSame('CASE-001', $desks[$desk->id]['case']['assetCode']);
        $this->assertSame('yellow', $desks[$desk->id]['case']['color']);
        $this->assertSame('MON-001', $desks[$desk->id]['monitor']['assetCode']);
        $this->assertSame('green', $desks[$desk->id]['monitor']['color']);
        $this->assertSame(route('qr.desk', $desk->qr_token), $desks[$desk->id]['url']);

        $this->assertSame('red', $desks[$emptyDesk->id]['color']);
        $this->assertNull($desks[$emptyDesk->id]['case']);
        $this->assertNull($desks[$emptyDesk->id]['monitor']);
    }

    public function test_it_reports_online_offline_and_missing_agent(): void
    {
        $room = Room::factory()->create();
        $onlineCase = Asset::factory()->caseUnit()->create();
        $offlineCase = Asset::factory()->caseUnit()->create();
        $revokedCase = Asset::factory()->caseUnit()->create();
        $noAgentCase = Asset::factory()->caseUnit()->create();

        AgentDevice::factory()->create(['asset_id' => $onlineCase->id]);
        AgentDevice::factory()->offline()->create(['asset_id' => $offlineCase->id]);
        AgentDevice::factory()->revoked()->create(['asset_id' => $revokedCase->id]);

        $this->deskWithAssets($room, 1, $onlineCase);
        $this->deskWithAssets($room, 2, $offlineCase);
        $this->deskWithAssets($room, 3, $revokedCase);
        $this->deskWithAssets($room, 4, $noAgentCase);
        $this->deskWithAssets($room, 5);

        $desks = collect(RoomScene3dBuilder::build($room)['desks'])->keyBy('number');

        $this->assertTrue($desks[1]['online']);
        $this->assertFalse($desks[2]['online']);
        $this->assertNull($desks[3]['online']);
        $this->assertNull($desks[4]['online']);
        $this->assertNull($desks[5]['online']);
    }

    public function test_device_details_are_only_visible_to_users_who_can_repair_assets(): void
    {
        $room = Room::factory()->create();
        $case = Asset::factory()->caseUnit()->create();
        AgentDevice::factory()->create([
            'asset_id' => $case->id,
            'hostname' => 'LAB-PC01',
            'ip_addresses' => ['10.1.2.3'],
            'logged_in_user' => 'student01',
        ]);
        $this->deskWithAssets($room, 1, $case);

        $guestDesk = RoomScene3dBuilder::build($room)['desks'][0];
        $userDesk = RoomScene3dBuilder::build($room, User::factory()->create())['desks'][0];
        $staffDesk = RoomScene3dBuilder::build($room, User::factory()->staff()->create())['desks'][0];

        $this->assertArrayNotHasKey('device', $guestDesk);
        $this->assertArrayNotHasKey('device', $userDesk);
        $this->assertSame('LAB-PC01', $staffDesk['device']['hostname']);
        $this->assertSame('10.1.2.3', $staffDesk['device']['ip']);
        $this->assertSame('student01', $staffDesk['device']['loggedInUser']);
        $this->assertNotNull($staffDesk['device']['lastSeenHuman']);
    }
}
