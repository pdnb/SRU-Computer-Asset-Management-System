<?php

namespace Tests\Feature\Qr;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_accessible_for_guests(): void
    {
        $this->get(route('qr.login'))->assertOk();
    }

    public function test_admin_can_login(): void
    {
        $admin = User::factory()->create([
            'role'      => UserRole::Admin,
            'is_active' => true,
            'password'  => bcrypt('secret'),
        ]);

        Livewire::test(\App\Livewire\Auth\LoginPage::class)
            ->set('email', $admin->email)
            ->set('password', 'secret')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($admin);
    }

    public function test_staff_can_login(): void
    {
        $staff = User::factory()->create([
            'role'      => UserRole::Staff,
            'is_active' => true,
            'password'  => bcrypt('secret'),
        ]);

        Livewire::test(\App\Livewire\Auth\LoginPage::class)
            ->set('email', $staff->email)
            ->set('password', 'secret')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($staff);
    }

    public function test_regular_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'role'      => UserRole::User,
            'is_active' => true,
            'password'  => bcrypt('secret'),
        ]);

        Livewire::test(\App\Livewire\Auth\LoginPage::class)
            ->set('email', $user->email)
            ->set('password', 'secret')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $staff = User::factory()->create([
            'role'      => UserRole::Staff,
            'is_active' => false,
            'password'  => bcrypt('secret'),
        ]);

        Livewire::test(\App\Livewire\Auth\LoginPage::class)
            ->set('email', $staff->email)
            ->set('password', 'secret')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_wrong_password_fails(): void
    {
        $admin = User::factory()->create([
            'role'      => UserRole::Admin,
            'is_active' => true,
            'password'  => bcrypt('correct'),
        ]);

        Livewire::test(\App\Livewire\Auth\LoginPage::class)
            ->set('email', $admin->email)
            ->set('password', 'wrong')
            ->call('login')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }
}
