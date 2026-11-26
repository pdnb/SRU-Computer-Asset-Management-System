<?php

namespace Tests\Feature;

use App\Models\Desk;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Livewire\Livewire;
use Tests\TestCase;

class RoomMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_prompts_to_select_room_when_rooms_exist(): void
    {
        Room::factory()->create(['name' => 'ห้องทดสอบเลือก']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('กรุณาเลือกห้องจากเมนูด้านซ้าย');
        $response->assertDontSee('พร้อมใช้');
    }

    public function test_homepage_shows_room_when_room_query_is_provided(): void
    {
        $room = Room::factory()->create(['name' => 'ห้องที่เลือกแล้ว']);

        $response = $this->get('/?room='.$room->id);

        $response->assertOk();
        $response->assertSee('ห้องที่เลือกแล้ว');
        $response->assertDontSee('กรุณาเลือกห้องจากเมนูด้านซ้าย');
    }

    public function test_room_shows_2d_grid_by_default(): void
    {
        $room = Room::factory()->create();
        Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 1]);

        $response = $this->get('/?room='.$room->id);

        $response->assertOk();
        $response->assertSee('โต๊ะผู้เรียน');
        $response->assertDontSee('<room-scene-3d', false);
    }

    public function test_room_shows_3d_scene_when_view_is_3d(): void
    {
        $room = Room::factory()->create();
        Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 1]);

        $response = $this->get('/?room='.$room->id.'&view=3d');

        $response->assertOk();
        $response->assertSee('<room-scene-3d', false);
        $response->assertSee('wire:poll.30s="refreshScene"', false);
        $response->assertDontSee('โต๊ะผู้เรียน');
    }

    /**
     * Livewire 4 injects only every other element of an @assets block when the view is toggled,
     * so the 3D script has to be the only tag in the block (no modulepreload link before it).
     */
    public function test_3d_scene_script_is_the_only_tag_in_its_livewire_asset_block(): void
    {
        $room = Room::factory()->create();
        $scriptUrl = Vite::asset('resources/js/room-scene-3d.js');

        $response = $this->get('/?room='.$room->id.'&view=3d');

        $response->assertSee('<script type="module" src="'.$scriptUrl.'"></script>', false);
        $response->assertDontSee('href="'.$scriptUrl.'"', false);
    }

    public function test_invalid_view_falls_back_to_2d_grid(): void
    {
        $room = Room::factory()->create();
        Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 1]);

        $response = $this->get('/?room='.$room->id.'&view=vr');

        $response->assertOk();
        $response->assertSee('โต๊ะผู้เรียน');
        $response->assertDontSee('<room-scene-3d', false);
    }

    public function test_refresh_scene_dispatches_updated_scene(): void
    {
        $room = Room::factory()->create();
        Desk::factory()->create(['room_id' => $room->id, 'desk_number' => 1]);

        Livewire::withQueryParams(['room' => $room->id, 'view' => '3d'])
            ->test('pages::room-map')
            ->call('refreshScene')
            ->assertDispatched('room-scene-updated', fn (string $event, array $params): bool => count($params['scene']['desks']) === 1);
    }

    public function test_homepage_shows_empty_state_when_no_rooms_exist(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('ยังไม่มีห้องเรียนในระบบ');
        $response->assertDontSee('กรุณาเลือกห้องจากเมนูด้านซ้าย');
    }
}
