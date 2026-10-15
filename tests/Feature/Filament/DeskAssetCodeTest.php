<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Desks\Pages\CreateDesk;
use App\Filament\Resources\Desks\Pages\EditDesk;
use App\Filament\Resources\Desks\Pages\ListDesks;
use App\Models\Desk;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeskAssetCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create(['is_active' => true]));
    }

    public function test_admin_can_create_desk_with_asset_code(): void
    {
        $room = Room::factory()->create();

        Livewire::test(CreateDesk::class)
            ->fillForm([
                'room_id' => $room->id,
                'desk_number' => 7,
                'asset_code' => 'DESK-100',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('desks', ['room_id' => $room->id, 'asset_code' => 'DESK-100']);
    }

    public function test_asset_code_is_optional(): void
    {
        $room = Room::factory()->create();

        Livewire::test(CreateDesk::class)
            ->fillForm([
                'room_id' => $room->id,
                'desk_number' => 8,
                'asset_code' => null,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('desks', ['room_id' => $room->id, 'desk_number' => 8, 'asset_code' => null]);
    }

    public function test_duplicate_asset_code_is_rejected(): void
    {
        Desk::factory()->withAssetCode('DESK-DUP')->create();
        $room = Room::factory()->create();

        Livewire::test(CreateDesk::class)
            ->fillForm([
                'room_id' => $room->id,
                'desk_number' => 9,
                'asset_code' => 'DESK-DUP',
            ])
            ->call('create')
            ->assertHasFormErrors(['asset_code' => 'unique']);
    }

    public function test_editing_desk_keeps_its_own_asset_code(): void
    {
        $desk = Desk::factory()->withAssetCode('DESK-KEEP')->create(['desk_number' => 3]);

        Livewire::test(EditDesk::class, ['record' => $desk->getRouteKey()])
            ->fillForm(['label' => 'แถวหน้า'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('desks', ['id' => $desk->id, 'asset_code' => 'DESK-KEEP', 'label' => 'แถวหน้า']);
    }

    public function test_desks_table_can_search_by_asset_code(): void
    {
        $match = Desk::factory()->withAssetCode('DESK-FIND-ME')->create(['desk_number' => 1]);
        $other = Desk::factory()->withAssetCode('DESK-OTHER')->create(['desk_number' => 2]);

        Livewire::test(ListDesks::class)
            ->searchTable('FIND-ME')
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$other]);
    }
}
