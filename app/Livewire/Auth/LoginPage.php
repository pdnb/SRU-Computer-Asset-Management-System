<?php

namespace App\Livewire\Auth;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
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
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], remember: false)) {
            throw ValidationException::withMessages([
                'email' => 'อีเมลหรือรหัสผ่านไม่ถูกต้อง',
            ]);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'บัญชีของคุณถูกระงับการใช้งาน',
            ]);
        }

        if ($user->role === UserRole::User) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'เฉพาะเจ้าหน้าที่และผู้ดูแลระบบเท่านั้นที่สามารถเข้าสู่ระบบได้',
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
            $this->redirect(route('qr.desk.home'), navigate: false);
        }
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.auth.login-page');
    }
}
