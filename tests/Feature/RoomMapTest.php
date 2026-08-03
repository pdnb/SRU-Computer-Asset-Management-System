<?php

namespace Tests\Feature;

use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_homepage_shows_empty_state_when_no_rooms_exist(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('ยังไม่มีห้องเรียนในระบบ');
        $response->assertDontSee('กรุณาเลือกห้องจากเมนูด้านซ้าย');
    }
}
