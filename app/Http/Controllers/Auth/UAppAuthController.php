<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class UAppAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $redirect = $request->query('redirect');

        if ($redirect && str_starts_with($redirect, url('/'))) {
            redirect()->setIntendedUrl($redirect);
        } else {
            redirect()->setIntendedUrl(route('room-map'));
        }

        return Socialite::driver('uapp')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $oauthUser = Socialite::driver('uapp')->user();
        } catch (InvalidStateException) {
            return $this->redirectWithError('การยืนยันตัวตนไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
        } catch (Throwable) {
            return $this->redirectWithError('ไม่สามารถเข้าสู่ระบบด้วยบัญชีมหาวิทยาลัยได้ กรุณาลองใหม่อีกครั้ง');
        }

        $email = Str::lower((string) $oauthUser->getEmail());

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $oauthUser->getName() ?? Str::before($email, '@'),
                'oauth_sub' => $oauthUser->getId(),
                'email_verified_at' => now(),
            ]
        );

        $user->refresh();

        if (! $user->canUseQrPortal()) {
            return $this->redirectWithError($user->qrPortalDenialMessage());
        }

        Auth::login($user, remember: true);
        Session::regenerate();

        return redirect()->intended(route('room-map'));
    }

    protected function redirectWithError(string $message): RedirectResponse
    {
        return redirect()
            ->route('qr.login')
            ->withErrors(['email' => $message]);
    }
}
