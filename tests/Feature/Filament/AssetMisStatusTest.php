<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Assets\Pages\EditAsset;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssetMisStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_mis_status_on_asset(): void
    {
        $admin = User::factory()->admin()->create();
        $asset = Asset::factory()->caseUnit()->create(['mis_status' => null]);

        Livewire::actingAs($admin)
            ->test(EditAsset::class, ['record' => $asset->getRouteKey()])
            ->fillForm([
                'mis_status' => '11',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('11', $asset->fresh()->mis_status);
    }

    public function test_staff_cannot_change_mis_status_when_saving_asset(): void
    {
        $staff = User::factory()->staff()->create();
        $asset = Asset::factory()->caseUnit()->create([
            'mis_status' => '10',
            'brand' => 'Dell',
        ]);

        Livewire::actingAs($staff)
            ->test(EditAsset::class, ['record' => $asset->getRouteKey()])
            ->fillForm([
                'mis_status' => '22',
                'brand' => 'HP',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $asset->refresh();

        $this->assertSame('10', $asset->mis_status);
        $this->assertSame('HP', $asset->brand);
    }
}
