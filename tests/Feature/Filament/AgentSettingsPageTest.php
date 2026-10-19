<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\AgentSettings;
use App\Models\User;
use App\Services\AgentSettingsPin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AgentSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_saves_pin(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(AgentSettings::class)
            ->assertOk()
            ->assertSee('ยังไม่ได้ตั้ง PIN')
            ->set('pin', '246810')
            ->set('pin_confirmation', '246810')
            ->call('savePin')
            ->assertHasNoErrors()
            ->assertSet('pin', null)
            ->assertSee('เปลี่ยนล่าสุด')
            ->assertSee("โดย {$admin->name}");

        $this->assertTrue(AgentSettingsPin::verify('246810', AgentSettingsPin::hash()));
    }

    public function test_mismatched_confirmation_is_rejected(): void
    {
        Livewire::actingAs(User::factory()->admin()->create())
            ->test(AgentSettings::class)
            ->set('pin', '1234')
            ->set('pin_confirmation', '4321')
            ->call('savePin')
            ->assertHasErrors(['pin_confirmation']);

        $this->assertNull(AgentSettingsPin::hash());
    }

    public function test_non_numeric_pin_is_rejected(): void
    {
        Livewire::actingAs(User::factory()->admin()->create())
            ->test(AgentSettings::class)
            ->set('pin', 'abcd')
            ->set('pin_confirmation', 'abcd')
            ->call('savePin')
            ->assertHasErrors(['pin']);
    }

    public function test_staff_cannot_access_page(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(AgentSettings::getUrl())
            ->assertForbidden();
    }
}
