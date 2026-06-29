<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;

class QrPrintActionSupport
{
    public static function openUrl(Action|BulkAction $action, string $url): void
    {
        $action->getLivewire()->js('window.open('.json_encode($url).', "_blank")');
    }
}
