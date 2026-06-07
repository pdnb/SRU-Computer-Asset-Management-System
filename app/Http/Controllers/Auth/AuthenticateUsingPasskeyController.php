<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Session;
use Spatie\LaravelPasskeys\Actions\FindPasskeyToAuthenticateAction;
use Spatie\LaravelPasskeys\Http\Controllers\AuthenticateUsingPasskeyController as BaseAuthenticateUsingPasskeyController;
use Spatie\LaravelPasskeys\Http\Requests\AuthenticateUsingPasskeysRequest;
use Spatie\LaravelPasskeys\Support\Config;

class AuthenticateUsingPasskeyController extends BaseAuthenticateUsingPasskeyController
{
    public function __invoke(AuthenticateUsingPasskeysRequest $request): RedirectResponse
    {
        $passkeyOptions = Session::pull('passkey-authentication-options');

        if (blank($passkeyOptions)) {
            return $this->invalidPasskeyResponse();
        }

        $findAuthenticatableUsingPasskey = Config::getAction(
            'find_passkey',
            FindPasskeyToAuthenticateAction::class,
        );

        $passkey = $findAuthenticatableUsingPasskey->execute(
            $request->input('start_authentication_response'),
            $passkeyOptions,
        );

        if (! $passkey) {
            return $this->invalidPasskeyResponse();
        }

        /** @var User|null $authenticatable */
        $authenticatable = $passkey->authenticatable;

        if (! $authenticatable) {
            return $this->invalidPasskeyResponse();
        }

        if (! $authenticatable->canUseQrPortal()) {
            session()->flash(
                'authenticatePasskey::message',
                $authenticatable->qrPortalDenialMessage() ?? __('passkeys::passkeys.invalid'),
            );

            return back();
        }

        $this->logInAuthenticatable($authenticatable, $request->boolean('remember'));

        $this->firePasskeyEvent($passkey, $request);

        return $this->validPasskeyResponse($request);
    }
}
