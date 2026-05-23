<?php

namespace App\Filament\Actions;

use Filament\Actions\BulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class PrintDeskQrBulkAction
{
    public static function make(): BulkAction
    {
        return BulkAction::make('printDeskQr')
            ->label('พิมพ์ QR')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->action(function (Collection $records, BulkAction $action): void {
                $url = route('qr.print.desks', [
                    'ids' => $records->pluck('id')->implode(','),
                ]);

                $action->getLivewire()->js('window.open(' . json_encode($url) . ', "_blank")');
            })
            ->deselectRecordsAfterCompletion();
    }
}
