<?php

namespace App\Livewire\Auth;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.qr')]
#[Title('เข้าสู่ระบบ — SRU Asset Tracking')]
class LoginPage extends Component
{
    public string $email = '';

    public string $password = '';

    public string $redirect = '';

    public function mount(string $redirect = ''): void
    {
        if (Auth::check() && Auth::user()->role !== UserRole::User) {
            $this->redirectSafely();
        }

        $this->redirect = $redirect;
    }

    public function login(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], remember: false)) {
            throw ValidationException::withMessages([
                'email' => 'อีเมลหรือรหัสผ่านไม่ถูกต้อง',
            ]);
        }

        $user = Auth::user();

        if (! $user->canUseQrPortal()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => $user->qrPortalDenialMessage(),
            ]);
        }

        session()->regenerate();

        $this->redirectSafely();
    }

    private function redirectSafely(): void
    {
        $target = $this->redirect;

        if ($target && str_starts_with($target, url('/'))) {
            $this->redirect($target, navigate: false);
        } else {
            $this->redirect(route('room-map'), navigate: false);
        }
    }

    public function render(): View
    {
        return view('livewire.auth.login-page');
    }
}
