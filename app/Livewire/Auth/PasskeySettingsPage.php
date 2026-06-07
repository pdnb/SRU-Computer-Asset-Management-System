<?php

namespace App\Livewire\Auth;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.qr')]
#[Title('จัดการ Passkey — SRU Asset Tracking')]
class PasskeySettingsPage extends Component
{
    public function render(): View
    {
        return view('livewire.auth.passkey-settings-page');
    }
}
