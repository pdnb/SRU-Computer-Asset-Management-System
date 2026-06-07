<?php

namespace Tests\Feature\Qr;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_passkey_settings_requires_authentication(): void
    {
        $this->get(route('qr.passkeys'))
            ->assertRedirect(route('qr.login'));
    }

    public function test_staff_can_access_passkey_settings(): void
    {
        $staff = User::factory()->create([
            'role' => UserRole::Staff,
            'is_active' => true,
        ]);

        $this->actingAs($staff)
            ->get(route('qr.passkeys'))
            ->assertOk()
            ->assertSee('จัดการ Passkey')
            ->assertSeeLivewire('passkeys');
    }

    public function test_inactive_staff_cannot_access_passkey_settings(): void
    {
        $staff = User::factory()->create([
            'role' => UserRole::Staff,
            'is_active' => false,
        ]);

        $this->actingAs($staff)
            ->get(route('qr.passkeys'))
            ->assertRedirect(route('qr.login', ['redirect' => route('qr.passkeys')]));
    }

    public function test_regular_user_cannot_access_passkey_settings(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('qr.passkeys'))
            ->assertForbidden();
    }

    public function test_can_use_qr_portal_helper(): void
    {
        $staff = User::factory()->make([
            'role' => UserRole::Staff,
            'is_active' => true,
        ]);

        $this->assertTrue($staff->canUseQrPortal());
        $this->assertNull($staff->qrPortalDenialMessage());
    }

    public function test_inactive_user_cannot_use_qr_portal(): void
    {
        $staff = User::factory()->make([
            'role' => UserRole::Staff,
            'is_active' => false,
        ]);

        $this->assertFalse($staff->canUseQrPortal());
        $this->assertSame('บัญชีของคุณถูกระงับการใช้งาน', $staff->qrPortalDenialMessage());
    }

    public function test_regular_user_cannot_use_qr_portal(): void
    {
        $user = User::factory()->make([
            'role' => UserRole::User,
            'is_active' => true,
        ]);

        $this->assertFalse($user->canUseQrPortal());
        $this->assertSame(
            'เฉพาะเจ้าหน้าที่และผู้ดูแลระบบเท่านั้นที่สามารถเข้าสู่ระบบได้',
            $user->qrPortalDenialMessage(),
        );
    }
}
